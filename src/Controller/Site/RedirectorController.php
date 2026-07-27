<?php declare(strict_types=1);
namespace SiteAddon\Controller\Site;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\View\Model\JsonModel;
use Laminas\Form\Form;
use Omeka\Form\Element\PropertySelect;
use Omeka\Stdlib\Message;
use SiteAddon\TraitGeneral;

class RedirectorController extends AbstractActionController
{

    use TraitGeneral;

    public function indexAction()
    {

        $request = $this->getRequest();
        // $routeMatch = $this->getMvcEvent()->getRouteMatch();
        // $params = $this->params();
        return new JsonModel([
            'RequestUri' => $request->getRequestUri(),
            'query' => $request->getQuery(),
        ]);

    }

    private function extractIdentifier(string $path, $patern = '')
    {

        // $path = parse_url($path, PHP_URL_PATH);
        $path = urldecode($path);
        $path = trim((string)$path, '/');
        if (preg_match($patern, $path, $matches)) {
            return current($matches);
        }
        return Null;

    }

    private function getRouterVals($route)
    {

        $response = $this->api()->searchOne('myroutes', ['name' => $route, 'active' => true]);
        if(!empty($response)){
            return $response->getContent();
        }
        return False;

    }

    private function getResource($identifier)
    {

        $identifier = addslashes($identifier);       
        $r = $this->getConnection()->executeQuery("SELECT * FROM `value` LEFT JOIN `resource` ON `resource`.`id` = `value`.`resource_id` WHERE `value` = '{$identifier}' LIMIT 1;")->fetchAssociative();
        if(!empty($r)){
            if($r['resource_type'] == 'Omeka\Entity\Item'){
                return $this->getApiManager()->read('items', $r['resource_id'])->getContent();
            }elseif($r['resource_type'] == 'Omeka\Entity\ItemSet'){
                return $this->getApiManager()->read('item_sets', $r['resource_id'])->getContent();
            }elseif($r['resource_type'] == 'Omeka\Entity\Media'){
                return $this->getApiManager()->read('media', $r['resource_id'])->getContent();
            }

        }
        return Null;

    }

    public function byPropAction()
    {
        
        $routeParams = $this->params()->fromRoute();
        $MyRouter = $this->getRouterVals($routeParams['page-slug']);
        if(!empty($MyRouter)){
            $request = $this->getRequest();
            $URI = $request->getRequestUri();
            $identifier = $this->extractIdentifier($URI, $MyRouter->content('patern'));           
            if(!empty($identifier)){
                $resource = $this->getResource($identifier);
            // $routeMatch = $this->getEvent()->getRouteMatch();
                if(!empty($resource)){
                    $url = $resource->siteUrl(Null, True);
                    // $url = substr($entry->siteUrl(Null, True), 0, -1).$entry->siteUrl();
                    $response = $this->getResponse();
                    $response->getHeaders()->addHeaderLine('Location', $url);
                    $response->setStatusCode($MyRouter->content('status'));
                    $response->sendHeaders();
                    return $response;
                }
            }           
        }

        $response = $this->getResponse();
        $response->setStatusCode(404);
        $response->sendHeaders();
        return $response;

    }

}
