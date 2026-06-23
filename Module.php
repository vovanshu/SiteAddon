<?php declare(strict_types=1);
/*
 * SiteAddon
 *
 *
 * @copyright Volodimir Shumeyko, 2026
 * @license 
 *
 */
namespace SiteAddon;

require __DIR__ . '/vendor/autoload.php';

require_once __DIR__ . '/src/TraitGeneral.php';
require_once __DIR__ . '/src/TraitModule.php';

use Laminas\EventManager\Event;
use Laminas\EventManager\SharedEventManagerInterface;
use Laminas\ModuleManager\ModuleEvent;
use Laminas\View\Renderer\PhpRenderer;
use Laminas\Mvc\MvcEvent;
use Omeka\Module\AbstractModule;
use Omeka\Permissions\Acl;
use Omeka\Api\Representation\UserRepresentation;
use SiteAddon\TraitGeneral;
use SiteAddon\TraitModule;

/**
 * SiteAddon
 *
 */
class Module extends AbstractModule
{

    use TraitGeneral;
    use TraitModule;

    public function onBootstrap(MvcEvent $event)
    {

        $this->mvcEvent = $event;
        $application = $event->getApplication();
        $this->setServiceLocator($application->getServiceManager());
        $this->attachListeners($this->getServiceLocator()->get('SharedEventManager'));
        $this->addDefAclRules();
        
        $eventManager = $application->getEventManager();
        $eventManager->attach(
            MvcEvent::EVENT_ROUTE,
            [$this, 'cacheGet'],
            1000
        );

        $eventManager->attach(
            MvcEvent::EVENT_FINISH,
            [$this, 'cacheSet'],
            -1000
        );

    }

    /**
     * Add ACL rules for this module.
     */
    protected function addDefAclRules()
    {

        $resources = [
            'SiteAddon\Controller\Admin\Settings',
        ];

        $this->getAcl()->deny(
            null,
            $resources
        );

        $this->getAcl()->deny(
            Acl::ROLE_SITE_ADMIN,
            $resources
        );

        $this->getAcl()->allow(
            Acl::ROLE_GLOBAL_ADMIN,
            $resources
        );

        $resources = [
            Controller\Site\BrowseController::class,
        ];
        $this->getAcl()->allow(
            null,
            $resources
        );
        $this->getAcl()->allow(
            null,
            [
                'SiteAddon\Api\Adapter\BrowsesAdapter',
                'SiteAddon\Entity\Browses',
            ],
            ['search', 'read']
        );

    }

    public function getConfigForm(PhpRenderer $renderer)
    {

        return $this->redirecToURL($renderer->url('admin/site-addon/default', ['controller' => 'settings', 'action' => 'edit']));

    }

    public function cacheGet(MvcEvent $event)
    {

        if($this->getSets('siteaddon_cache_enable') == 'true'){
            $request = $event->getRequest();
            if (!$request instanceof \Laminas\Http\Request) {
                return;
            }
            if (!$request->isGet()) {
                return;
            }
            if($this->getRoleCurrentUser() !== 'public'){
                return;
            }

            $excluded = $this->getItSets('siteaddon_cache_excluded');
            $excluded = $this->stringToList($excluded);
            $path = $request->getUri()->getPath();
            foreach ($excluded as $prefix) {
                if (str_starts_with($path, $prefix)) {
                    return;
                }
            }

            $cache = $this->getServiceLocator()->get('CacheManager');
            $cache->storage_init($this->getSets('siteaddon_cache_driver'), $this->getSets('siteaddon_cache_namespace'), $this->getSets('siteaddon_cache_life_time'));
            $html = $cache->get($cache->prepCacheKey($request));

            if ($html) {
                $response = $event->getResponse();
                $response->setContent($html);
                $event->stopPropagation(true);
                return $response;
            }
        }

    }

    public function cacheSet(MvcEvent $event)
    {

        if($this->getSets('siteaddon_cache_enable') == 'true'){
            $request = $event->getRequest();
            if (!$request instanceof \Laminas\Http\Request) {
                return;
            }            
            if (!$request->isGet()) {
                return;
            }
            if($this->getRoleCurrentUser() !== 'public'){
                return;
            }
            $excluded = $this->getItSets('siteaddon_cache_excluded');
            $excluded = $this->stringToList($excluded);
            // $used = $this->getItSets('siteaddon_cache_used');
            // $used = $this->stringToList($used);
            $path = $request->getUri()->getPath();
            foreach ($excluded as $prefix) {
                if (str_starts_with($path, $prefix)) {
                    return;
                }
            }
            // foreach ($used as $prefix) {
                // if (!str_starts_with($path, $prefix)) {
                    // return;
                // }
            // }
            $siteSlug = $this->getStatus()->getRouteParam('site-slug');
            $tags = ['site-'.$siteSlug, 'pages'] + explode('/', $path);
            $response = $event->getResponse();
            if ($response->getStatusCode() !== 200) {
                return;
            }

            
            // print_r(get_class_methods($request));
            // print_r(get_class_methods($response));
            // print_r($response->getHeaders()->toArray());
            $contentType = $response->getHeaders()->get('Content-Type');
            if (!empty($contentType)) {
                if (str_starts_with($contentType->getFieldValue(), 'application/json')) {
                    return;
                }
            }

            $html = $response->getContent();
            if (!$html) {
                return;
            }
            
            $cache = $this->getServiceLocator()->get('CacheManager');
            $cache->set($cache->getCacheKey(), $html, intval($this->getSets('siteaddon_cache_ttl')), $tags);
            $cache->cleanerCache();
        }

    }

    public function attachListeners(SharedEventManagerInterface $sharedEventManager): void
    {

        $sharedEventManager->attach(
            '*',
            'view.layout',
            [$this, 'handlerView']
        );

        $sharedEventManager->attach(
            \Omeka\Form\SiteSettingsForm::class,
            'form.add_elements',
            [$this, 'appendFieldsSiteSettings']
        );

        $sharedEventManager->attach(
            \Omeka\Form\SiteSettingsForm::class,
            'form.add_input_filters',
            [$this, 'handleSettingsFilters']
        );

        $sharedEventManager->attach(
            \Omeka\Form\SettingForm::class,
            'form.add_elements',
            [$this, 'appendFieldsSettings']
        );

        $sharedEventManager->attach(
            \Omeka\Form\SettingForm::class,
            'form.add_input_filters',
            [$this, 'handleSettingsFilters']
        );

    }

    public function handlerView(Event $event): void
    {

        /** @var \Laminas\View\Renderer\PhpRenderer $view */
        $view = $event->getTarget();
        $params = $view->params()->fromRoute();
        // $query = $view->params()->fromQuery();

        // $plugins = $view->getHelperPluginManager();
        // $assetUrl = $plugins->get('assetUrl');

        $controller = False;
        $action = False;

        if(!empty($params['__CONTROLLER__'])){
            $controller = $params['__CONTROLLER__'];
        }elseif(!empty($params['controller'])){
            $controller = $params['controller'];
        }
        if(!empty($params['action'])){
            $action = $params['action'];
        }

        if ($view->status()->isSiteRequest()) {

            if($controller == 'item' && $action == 'show'){

                if(!empty($params['id'])){
                    $item = $view->api()->searchOne('items', ['id' => $params['id']])->getContent();
                    if(!empty($item)){
                        $media = $item->media();
                        if(!empty($media)){
                            foreach ($media as $file){
                                if (stripos($file->mediaType(), 'pdf') !== false){
                                    $view->headMeta()->appendName('citation_pdf_url', $file->originalUrl());
                                }
                                $view->headLink(['rel' => 'item', 'href' => $file->originalUrl(), 'type' => $file->mediaType()], 'APPEND');
                            }
                        }
                    }


                // if ($faviconAsset) {
                    // $view->headLink(['rel' => 'icon', 'href' => $faviconAsset->assetUrl()], 'PREPEND');
                // }
                }
            } 

        }
        // Get the favicon href.

        // if(!empty($params['__ADMIN__'])){
            // $plugins->get('headScript')->appendFile($assetUrl('js/admin-ui.js', 'RolesManager'), 'text/javascript', ['defer' => 'defer']);
        // }
        // if(!empty($params['__SITE__'])){
            // if($controller == 'item' && $action == 'show'){

                // if(!empty($media)){
                //     foreach ($media as $file){
                //         if (stripos($file->mediaType(), 'pdf') !== false){
                //             $this->headMeta()->appendName('citation_pdf_url', $file->originalUrl());
                //         }
                //     }
                // }
            // <link href="https://dspace9.nupp.edu.ua/bitstreams/316e4e66-3ab6-40f1-9dda-9b54162b3338/download" rel="item" type="application/pdf">

            // }
        // }

    }

    public function appendFieldsSettings(Event $event): void
    {

        // if($this->getSets('siteaddon_in_global_settings') == 'true'){
            $fieldset = new Form\SettingsFieldset;
            $fieldset->setServiceLocator($this->getServiceLocator());
            $fieldset->addFields($event->getTarget());
            $this->memFilterAllowEmpty($fieldset->memFilterAllowEmpty());
        // }

    }

    public function appendFieldsSiteSettings(Event $event): void
    {

        if($this->getSets('siteaddon_in_site_settings') == 'true'){
            $fieldset = new Form\SiteSettingsFieldset;
            $fieldset->setServiceLocator($this->getServiceLocator());
            $fieldset->addFields($event->getTarget());
            $this->memFilterAllowEmpty($fieldset->memFilterAllowEmpty());
        }

    }

    public function handleSettingsFilters(Event $event): void
    {

        $inputFilter = $event->getParam('inputFilter');
        $allowedEmpty = $this->memFilterAllowEmpty();
        if(!empty($allowedEmpty)){
            foreach($allowedEmpty as $var){
                if(is_array($var)){
                    foreach($var as $group => $name){
                        $inputFilter->get($group)->add([
                            'name' => $name,
                            'allow_empty' => true,
                        ]);
                    }
                }else{
                    $inputFilter->add([
                        'name' => $var,
                        'required' => false,
                        'allow_empty' => true,
                    ]);
                }
            }
        }

    }

}
