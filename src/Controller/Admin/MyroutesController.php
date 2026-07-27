<?php declare(strict_types=1);
namespace SiteAddon\Controller\Admin;

// use Laminas\Http\Response;
use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\View\Model\JsonModel;
use Laminas\Mvc\MvcEvent;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Query\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\ORM\EntityManager;
use Omeka\Form\ConfirmForm;
use Omeka\Stdlib\Message;
use Omeka\Mvc\Exception;
use Omeka\Api\Request;
use Omeka\Api\Response;
use SiteAddon\Form\MyroutesForm;
use SiteAddon\TraitGeneral;

class MyroutesController extends AbstractActionController
{
    use TraitGeneral;

    public function __construct($serviceLocator = Null, $requestedName = Null, $options = Null)
    {
        $this->setServiceLocator($serviceLocator);
        // parent::__construct($serviceLocator);

    }

    public function indexAction()
    {

        $request = $this->getRequest();
        // $routeMatch = $this->getMvcEvent()->getRouteMatch();
        $params = $this->params();
        return new JsonModel([
            'params' => $params,
            'query' => $request->getQuery(),
        ]);

    }

    public function browseAction()
    {

        $this->setBrowseDefaults('name', 'asc');
        $response = $this->api()->search('myroutes', $this->params()->fromQuery());
        $this->paginator($response->getTotalResults(), $this->params()->fromQuery('page'));
        $resources = $response->getContent();
        return new ViewModel([
            'resources' => $resources
        ]);

    }


    public function addAction()
    {

        $form = $this->getForm(MyroutesForm::class);
        $form->setAttribute('action', $this->url()->fromRoute(null, [], true));
        $form->setAttribute('enctype', 'multipart/form-data');
        $form->setAttribute('id', 'add-myroute');
        if ($this->getRequest()->isPost()) {
            $data = $this->params()->fromPost();
            // print_r($data);
            $form->setData($data);
            if ($form->isValid()) {
                if(!empty($data['status'])){
                    $data['o:content']['status'] = $data['status'];
                }
                if(!empty($data['property'])){
                    $data['o:content']['property'] = $data['property'];
                }
                if(!empty($data['patern'])){
                    $data['o:content']['patern'] = $data['patern'];
                }
                $response = $this->api($form)->create('myroutes', $data);
                if ($response) {
                    if(!empty($data['o:active'])){
                        $this->setCustomConfigsVal('myroutes', $data['o:name'], $data['o:type']);
                    }else{
                        $this->setCustomConfigsVal('myroutes', $data['o:name']);
                    }
                    $message = new Message(
                        'My Route successfully created.' // @translate
                    );
                    $this->messenger()->addSuccess($message);
                    return $this->redirect()->toRoute('admin/site-addon/id', ['controller' => 'myroutes', 'action' => 'edit', 'id' => $response->getContent()->id()]);
                }
            } else {
                $this->messenger()->addFormErrors($form);
            }
        }
        $view = new ViewModel;
        $view->setVariable('form', $form);
        return $view;

    }

    public function editAction()
    {

        $id = $this->params('id');
        $entity = $this->api()->read('myroutes', $id)->getContent();
        $data = $entity->jsonSerialize();
        $form = $this->getForm(MyroutesForm::class);
        $form->setAttribute('action', $this->url()->fromRoute(null, [], true));
        $form->setAttribute('enctype', 'multipart/form-data');
        $form->setAttribute('id', 'edit-myroute');
        if(!empty($data['o:content'])){
            foreach($data['o:content'] as $key => $value){
                $data[$key] = $value;
            }
        }
        $form->populateValues($data);
        if ($this->getRequest()->isPost()) {
            $data = $this->params()->fromPost();
            $form->setData($data);
            if ($form->isValid()) {
                if(!empty($data['status'])){
                    $data['o:content']['status'] = $data['status'];
                }
                if(!empty($data['property'])){
                    $data['o:content']['property'] = $data['property'];
                }
                if(!empty($data['patern'])){
                    $data['o:content']['patern'] = $data['patern'];
                }
                $response = $this->api($form)->update('myroutes', $entity->id(), $data);
                if ($response) {
                    if(!empty($data['o:active'])){
                        $this->setCustomConfigsVal('myroutes', $data['o:name'], $data['o:type']);
                    }else{
                        $this->setCustomConfigsVal('myroutes', $data['o:name']);
                    }
                    $message = new Message(
                        'My Route successfully update.' // @translate
                    );
                    $this->messenger()->addSuccess($message);
                    return $this->redirect()->toRoute('admin/site-addon/id', ['controller' => 'myroutes', 'action' => 'edit', 'id' => $response->getContent()->id()]);
                }
            } else {
                $this->messenger()->addFormErrors($form);
            }
        }
        $view = new ViewModel;
        $view->setVariable('data', $data);
        $view->setVariable('form', $form);
        return $view;

    }


    public function deleteConfirmAction()
    {

        $id = $this->params('id');
        $entity = $this->api()->read('myroutes', $id)->getContent();
        $view = new ViewModel([
            'resource' => $entity,
            'resourceLabel' => 'My Route ', // @translate
            'partialPath' => 'site-addon/admin/myroutes/show-details',
        ]);
        return $view
            ->setTemplate('site-addon/admin/myroutes/delete-confirm-details')
            ->setTerminal(true);
    }

    public function deleteAction()
    {
        if ($this->getRequest()->isPost()) {
            $form = $this->getForm(ConfirmForm::class);
            $form->setData($this->getRequest()->getPost());
            if ($form->isValid()) {
                $id = $this->params('id');
                $entity = $this->api()->read('myroutes', $id)->getContent();
                $response = $this->api($form)->delete('myroutes', $entity->id());
                if ($response) {
                    $this->messenger()->addSuccess('My Route successfully deleted.'); // @translate
                }
            } else {
                $this->messenger()->addFormErrors($form);
            }
        }
        return $this->redirect()->toRoute('admin/site-addon/default', ['controller' => 'myroutes', 'action' => 'browse']);
    }

    public function showDetailsAction()
    {

        $id = $this->params('id');
        $entity = $this->api()->read('myroutes', $id)->getContent();
        $view = new ViewModel([
            'resource' => $entity,
        ]);
        return $view->setTerminal(true);

    }
}
