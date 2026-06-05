<?php declare(strict_types=1);
/*
 * CrawlersOptimizer
 *
 *
 * @copyright Volodimir Shumeyko, 2026
 * @license 
 *
 */
namespace CrawlersOptimizer;

require_once __DIR__ . '/src/TraitGeneral.php';
require_once __DIR__ . '/src/TraitModule.php';

use Laminas\EventManager\Event;
use Laminas\EventManager\SharedEventManagerInterface;
use Laminas\ModuleManager\ModuleEvent;
use Laminas\View\Renderer\PhpRenderer;
use Omeka\Module\AbstractModule;
use Omeka\Permissions\Acl;
use Omeka\Api\Representation\UserRepresentation;
use CrawlersOptimizer\TraitGeneral;
use CrawlersOptimizer\TraitModule;

/**
 * CrawlersOptimizer
 *
 */
class Module extends AbstractModule
{

    use TraitGeneral;
    use TraitModule;

    // public function onEventMergeConfig(ModuleEvent $event): void
    // {

        // if(file_exists($this->modulePath() . '/config/permissions.php')){
        //     $permissions = [];
        //     $listperms = (include $this->modulePath() . '/config/permissions.php');
        //     foreach($listperms as $name => $dt){
        //         $filename = $this->modulePath() . '/config/permissions/'.$name.'.php';
        //         if(file_exists($filename)){
        //             try {
        //                 $permissions = array_merge_recursive($permissions, (include $filename));
        //             } catch (\Exception $e) {
        //                 $this->getLogger()->err($e->getMessage());
        //             }
        //         }
        //     }
        //     if(!empty($permissions)){
        //         /** @var \Laminas\ModuleManager\Listener\ConfigListener $configListener */
        //         $configListener = $event->getParam('configListener');
        //         // At this point, the config is read only, so it is copied and replaced.
        //         $config = $configListener->getMergedConfig(false);
        //         $config = array_replace_recursive($config, ['permissions' => $permissions]);
        //         $configListener->setMergedConfig($config);
        //     }
        // }

    // }

    /**
     * Add ACL rules for this module.
     */
    protected function addDefAclRules()
    {

        $resources = [
            'CrawlersOptimizer\Controller\Admin\Settings',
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
            ['CrawlersOptimizer\Api\Adapter\BrowsesAdapter'],
            ['search', 'read']
        );

    }

    public function getConfigForm(PhpRenderer $renderer)
    {

        return $this->redirecToURL($renderer->url('admin/crawlers-optimizer/default', ['controller' => 'settings', 'action' => 'edit']));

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
        $query = $view->params()->fromQuery();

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

    public function appendFieldsSiteSettings(Event $event): void
    {

        // $fieldset = new Form\SiteSettingsFieldset;
        // $fieldset->setServiceLocator($this->getServiceLocator());
        // $fieldset->addFields($event->getTarget());
        // $this->memFilterAllowEmpty($fieldset->memFilterAllowEmpty());

    }

    public function handleSettingsFilters(Event $event): void
    {

        // $inputFilter = $event->getParam('inputFilter');
        // $allowedEmpty = $this->memFilterAllowEmpty();
        // if(!empty($allowedEmpty)){
        //     foreach($allowedEmpty as $var){
        //         if(is_array($var)){
        //             foreach($var as $group => $name){
        //                 $inputFilter->get($group)->add([
        //                     'name' => $name,
        //                     'allow_empty' => true,
        //                 ]);
        //             }
        //         }else{
        //             $inputFilter->add([
        //                 'name' => $var,
        //                 'required' => false,
        //                 'allow_empty' => true,
        //             ]);
        //         }
        //     }
        // }

    }

}
