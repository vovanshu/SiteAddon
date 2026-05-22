<?php declare(strict_types=1);
namespace CrawlersOptimizer\Controller\Site;

use Laminas\Http\Response;
use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Omeka\Form\ConfirmForm;
use Omeka\Stdlib\Message;
use Omeka\Mvc\Exception;
// use RolesManager\Form\RoleAddForm;
// use RolesManager\Form\RoleModForm;
// use RolesManager\Form\RoleEditForm;
use CrawlersOptimizer\TraitGeneral;

class BrowseController extends AbstractActionController
{
    use TraitGeneral;

    public function indexAction()
    {

        return $this->titleAction();

    }

    public function titleAction()
    {

        $site = $this->currentSite();

        $this->browse()->setDefaults('items');

        $view = new ViewModel;

        $query = $this->params()->fromQuery();
        $query['site_id'] = $site->id();
        if ($this->siteSettings()->get('browse_attached_items', false)) {
            $query['site_attachments_only'] = true;
        }
        if ($itemSetId = $this->params('item-set-id')) {
            $itemSetResponse = $this->api()->read('item_sets', $itemSetId);
            $itemSet = $itemSetResponse->getContent();
            $view->setVariable('itemSet', $itemSet);
            $query['item_set_id'] = $itemSetId;
        }

        $response = $this->api()->search('items', $query);
        $this->paginator($response->getTotalResults());
        $items = $response->getContent();

        $view->setVariable('site', $site);
        $view->setVariable('items', $items);
        $view->setVariable('resources', $items);
        $view->setTemplate('omeka/site/item/browse');
        return $view;

    }

    public function dateissuedAction()
    {

        $site = $this->currentSite();

        $this->browse()->setDefaults('items');

        $view = new ViewModel;

        $query = $this->params()->fromQuery();
        $query['site_id'] = $site->id();
        // if(!isset($query['sort_by'])) {
            $query['sort_by'] = 'numeric:timestamp:23';    
        // }
        // if(!isset($query['sort_order'])) {
            // $query['sort_order'] = 'desc';
            // $query['sort_order'] = 'asc';
        // }
        
        if ($this->siteSettings()->get('browse_attached_items', false)) {
            $query['site_attachments_only'] = true;
        }
        if ($itemSetId = $this->params('item-set-id')) {
            $itemSetResponse = $this->api()->read('item_sets', $itemSetId);
            $itemSet = $itemSetResponse->getContent();
            $view->setVariable('itemSet', $itemSet);
            $query['item_set_id'] = $itemSetId;
        }

        $response = $this->api()->search('items', $query);
        $this->paginator($response->getTotalResults());
        $items = $response->getContent();

        $view->setVariable('site', $site);
        $view->setVariable('items', $items);
        $view->setVariable('resources', $items);
        $view->setTemplate('omeka/site/item/browse');
        return $view;

    }

    // public function showDetailsAction()
    // {

    //     $entity = $this->getEntity();
    //     $view = new ViewModel([
    //         'resource' => $entity
    //     ]);
    //     return $view->setTerminal(true);

    // }

    // public function deleteAction()
    // {

    //     if ($this->getRequest()->isPost()) {
    //         $form = $this->getForm(ConfirmForm::class);
    //         $form->setData($this->getRequest()->getPost());
    //         if ($form->isValid()) {
    //             $entity = $this->getEntity();
    //             $response = $this->api($form)->delete('roles', $entity->id());
    //             if ($response) {
    //                 $this->messenger()->addSuccess('Role successfully deleted.'); // @translate
    //             }
    //         } else {
    //             $this->messenger()->addFormErrors($form);
    //         }
    //     }
    //     return $this->redirect()->toRoute('admin/roles');

    // }

    // public function deleteConfirmAction()
    // {

    //     $entity = $this->getEntity();
    //     if(!empty($entity)){
    //         $form = $this->getForm(ConfirmForm::class);
    //         $form->setAttribute('action', $entity->url('delete'));
    //         if($entity->created() && $entity->countUser() > 0){
    //             $form->get('submit')->setAttribute('disabled', 'disabled');
    //         }
    //         $view = new ViewModel();
    //         $view->setVariable('form', $form);
    //         $view->setVariable('resource', $entity);
    //         $view->setTemplate('roles-manager/admin/role/delete-confirm');
    //         return $view->setTerminal(true);
    //     }

    // }

}
