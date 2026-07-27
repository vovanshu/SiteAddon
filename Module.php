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
// use Omeka\Api\Representation\UserRepresentation;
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


    public function onEventMergeConfig(ModuleEvent $event): void
    {

        if(file_exists(OMEKA_PATH . '/config/custom.config.php')){
            $custom_config = include OMEKA_PATH . '/config/custom.config.php';
            if(!empty($custom_config['SiteAddon'])){
                /** @var \Laminas\ModuleManager\Listener\ConfigListener $configListener */
                $configListener = $event->getParam('configListener');
                $config = $configListener->getMergedConfig(false);
                if(!empty($custom_config['SiteAddon']['myroutes'])){
                    try {
                        $rc = $this->getConfigMyRouter($custom_config['SiteAddon']['myroutes']);
                        // $config['router']['routes'] = array_merge_recursive($config['router']['routes'], $rc);
                        $config['router']['routes']['site']['child_routes'] = array_merge_recursive($config['router']['routes']['site']['child_routes'], $rc);
                    } catch (\Exception $e) {
                        $this->getLogger()->err($e->getMessage());
                    }
                }

                $configListener->setMergedConfig($config);
            }
        }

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
            Controller\Site\RedirectorController::class,
        ];
        $this->getAcl()->allow(
            null,
            $resources
        );
        $this->getAcl()->allow(
            null,
            [
                'SiteAddon\Api\Adapter\MyroutesAdapter',
                'SiteAddon\Api\Adapter\BrowsesAdapter',
                'SiteAddon\Entity\Browses',
            ],
            ['search', 'read']
        );

    }

    private function getConfigMyRouter($myroutes)
    {

        $rc = [];
        foreach($myroutes as $route => $type){
            if($type == 'browses'){
                $rc['site-addon-'.$route] = [
                    'type' => 'Segment',
                    'options' => [
                        'route' => '/'.$route.'[/:action]',
                        'constraints' => [
                            'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                        ],
                        'defaults' => [
                            '__NAMESPACE__' => 'SiteAddon\Controller\Site',
                            '__CONTROLLER__' => 'SiteAddonBrowses',
                            'controller' => Controller\Site\BrowseController::class,
                            'action' => 'index',
                            'page-slug' => $route,
                        ],
                    ],
                    'may_terminate' => true,
                ];
            }elseif($type == 'redirectbyprop'){
                $rc['site-addon-'.$route] = [
                    'type' => 'Literal',
                    'options' => [
                        'route' => '/'.$route,
                        'defaults' => [
                            '__NAMESPACE__' => 'SiteAddon\Controller\Site',
                            '__CONTROLLER__' => 'SiteAddonRedirector',
                            'controller' => Controller\Site\RedirectorController::class,
                            'action' => 'by-prop',
                            'page-slug' => $route,
                        ],
                    ],
                    'may_terminate' => true,
                    'child_routes' => [
                        'file' => [
                            'type' => \Laminas\Router\Http\Regex::class,
                            'options' => [
                                'regex' => '/(?<name>.+)',
                                'spec'  => '/%name%',
                            ],
                        ],
                    ],
                ];
            }elseif($type == 'redirecturl'){

            }
        }
        return $rc;

    }

    public function getConfigForm(PhpRenderer $renderer)
    {

        return $this->redirecToURL($renderer->url('admin/site-addon/default', ['controller' => 'settings', 'action' => 'edit']));

    }

    protected function attachAppListeners($appEventManager)
    {

        // $appEventManager->attach(
        //     MvcEvent::EVENT_ROUTE,
        //     [$this, 'attacheRoters'],
        //     1000
        // );

        $appEventManager->attach(
            MvcEvent::EVENT_ROUTE,
            [$this, 'cacheGet'],
            1000
        );

        $appEventManager->attach(
            MvcEvent::EVENT_FINISH,
            [$this, 'cacheSet'],
            -1000
        );
    }

    // public function attacheRoters(Event $event)
    // {

    //     $services = $this->getServiceLocator();
    //     $router = $services->get('Router');
    //     // echo get_class($router).'<br>';
    //     // $router = $event->getRouter();
    //     // echo get_class($router).'<br>';
    //     // $routes = $event->getRouter()->getRoutes();

    //     $router->addRoute(
    //                 'site-addon-browse',
    //                 [
    //                     'type' => 'Segment',
    //                     'options' => [
    //                         'route' => '/browse[/:action][/:name]',
    //                         'constraints' => [
    //                             'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
    //                             'name' => '[a-zA-Z][a-zA-Z0-9_-]*',
    //                         ],
    //                         'defaults' => [
    //                             '__NAMESPACE__' => 'SiteAddon\Controller\Site',
    //                             '__CONTROLLER__' => 'SiteAddon',
    //                             'controller' => SiteAddon\Controller\Site\BrowseController::class,
    //                             'action' => 'index',
    //                             'name' => '',
    //                         ],
    //                     ],
    //                     'may_terminate' => true,
    //                 ]
    //     );


    // }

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

        // $routeMatch = $event->getRouteMatch();
        // var_dump($routeMatch->getParams());
        // die;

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
            $siteSlug = $this->getStatus()->getRouteParam('site-slug');
            $tags = ['site-'.$siteSlug, 'pages'] + explode('/', $path);
            $response = $event->getResponse();
            if ($response->getStatusCode() !== 200) {
                return;
            }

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
                    
            $timeout = $this->getSets('siteaddon_cache_timeout_cleaner');
            $last = $this->getSets('siteaddon_cache_last_cleaned');
            $current = date('U');
            if($timeout > 0 && $last + $timeout < $current){
                if($last > 0){
                    $cache->cleanerCache('default');
                }
                $this->setSets('siteaddon_cache_last_cleaned', $current);
            }
        }

    }

    public function attachListeners(SharedEventManagerInterface $sharedEventManager): void
    {

        // $sharedEventManager->attach(
        //     'Laminas\Mvc\Application',
        //     'route',
        //     [$this, 'attacheRoters'],
        //     1000
        // );

        $sharedEventManager->attach(
            '*',
            'view.layout',
            [$this, 'handlerView']
        );

        $sharedEventManager->attach(
            '*',
            'api.search.query.finalize',
            [$this, 'handlerSearchQuery']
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

    public function handlerSearchQuery(Event $event): void
    {

        $qb = $event->getParam('queryBuilder');
        $request = $event->getParam('request');
        $RequestContent = $request->getContent();

    }

    public function handlerView(Event $event): void
    {

        /** @var PhpRenderer $view */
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

        if($this->getSets('siteaddon_in_global_settings') == 'true'){
            $fieldset = new Form\SettingsFieldset;
            $fieldset->setServiceLocator($this->getServiceLocator());
            $fieldset->addFields($event->getTarget());
            $this->memFilterAllowEmpty($fieldset->memFilterAllowEmpty());
        }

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
