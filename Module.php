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

    public function onEventMergeConfig(ModuleEvent $event): void
    {

        if(file_exists($this->modulePath() . '/config/permissions.php')){
            $permissions = [];
            $listperms = (include $this->modulePath() . '/config/permissions.php');
            foreach($listperms as $name => $dt){
                $filename = $this->modulePath() . '/config/permissions/'.$name.'.php';
                if(file_exists($filename)){
                    try {
                        $permissions = array_merge_recursive($permissions, (include $filename));
                    } catch (\Exception $e) {
                        $this->getLogger()->err($e->getMessage());
                    }
                }
            }
            if(!empty($permissions)){
                /** @var \Laminas\ModuleManager\Listener\ConfigListener $configListener */
                $configListener = $event->getParam('configListener');
                // At this point, the config is read only, so it is copied and replaced.
                $config = $configListener->getMergedConfig(false);
                $config = array_replace_recursive($config, ['permissions' => $permissions]);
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
            Controller\Admin\SettingsController::class,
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

    }

    public function getConfigForm(PhpRenderer $renderer)
    {

        return $this->redirecToURL($renderer->url('admin/crawlers-optimizer-settings', ['action' => 'edit']));

    }

    public function attachListeners(SharedEventManagerInterface $sharedEventManager): void
    {

        $sharedEventManager->attach(
            '*',
            'view.layout',
            [$this, 'handlerView']
        );

    }

    public function handlerView(Event $event): void
    {

        /** @var \Laminas\View\Renderer\PhpRenderer $view */
        $view = $event->getTarget();
        $params = $view->params()->fromRoute();

        $plugins = $view->getHelperPluginManager();
        $assetUrl = $plugins->get('assetUrl');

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

        if(!empty($params['__ADMIN__'])){
            // $plugins->get('headScript')->appendFile($assetUrl('js/admin-ui.js', 'RolesManager'), 'text/javascript', ['defer' => 'defer']);
        }

    }

}
