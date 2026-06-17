<?php declare(strict_types=1);
namespace SiteAddon\Controller\Site;

// use Laminas\Http\Response;
use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\View\Model\JsonModel;
use Laminas\Mvc\MvcEvent;
use Doctrine\DBAL\Connection;
// use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Query\QueryBuilder;
// use Doctrine\ORM\Tools\Pagination\Paginator;
// use Doctrine\ORM\EntityManager;
// use Omeka\Form\ConfirmForm;
// use Omeka\Stdlib\Message;
use Omeka\Mvc\Exception;
// use Omeka\Api\Request;
// use Omeka\Api\Response;
use SiteAddon\TraitGeneral;
// use SiteAddon\Api\Representation\BrowsesRepresentation;
// use SiteAddon\Entity\Browses;

class BrowseController extends AbstractActionController
{
    use TraitGeneral;

    /**
     * Execute the request
     *
     * @param  MvcEvent $e
     * @return mixed
     * @throws Exception\DomainException
     */
    public function onDispatch(MvcEvent $e)
    {
        $this->setMvcEvent($e);
        $routeMatch = $e->getRouteMatch();
        if (! $routeMatch) {
            /**
             * @todo Determine requirements for when route match is missing.
             *       Potentially allow pulling directly from request metadata?
             */
            throw new DomainException('Missing route matches; unsure how to retrieve action');
        }

        if($this->getItSets('siteaddon_browse_enable') == 'true'){
            $action = $routeMatch->getParam('action', 'not-found');
            $method = static::getMethodFromAction($action);

            $query = $this->params()->fromQuery();
            $request = $this->getRequest();

            $browses = $this->api()->search('browses', ['name' => $action, 'active' => true])->getContent();
            if (!empty($browses[0])) {
                $browse = $browses[0];
                $method = $browse->type().'ItemsView';
                if (method_exists($this, $method)) {
                    $actionResponse = $this->$method($query, $browse);
                }
                if(empty($actionResponse)){
                    if($this->isAppDevMode()){
                        $actionResponse = new JsonModel([
                            'action' => $action,
                            'query' => $request->getQuery(),
                            'browse' => $browse
                        ]);
                    }else{
                        $actionResponse = $this->notFoundAction();
                    }
                }
            }elseif (method_exists($this, $method)) {
                $actionResponse = $this->$method($query);
            }else{
                if($this->isAppDevMode()){
                    $actionResponse = new JsonModel([
                        'action' => $action,
                        'query' => $request->getQuery(),
                    ]);
                }else{
                    $actionResponse = $this->notFoundAction();
                }
            }
        }else{
            $actionResponse = $this->notFoundAction();
        }
        $e->setResult($actionResponse);
        return $actionResponse;

    }

    public function indexAction($query = [])
    {
       
        $query = $this->params()->fromQuery();
        return $this->defaultItemsView($query);

    }

    private function defaultItemsView($query = [], $browse = Null)
    {

        $this->browse()->setDefaults('items');
        if(is_array($browse)){
            $content = $browse['content'];
            $title = $browse['label'];
        }elseif(is_object($browse)){
            $content = $browse->content();
            $title = $browse->label();
        }else{
            $content = ['sort_by' => Null, 'sort_order' => $this->getConf('browser_default_sort_order')];
            $title = 'Browse'; // @translate
        }
        
        $site = $this->currentSite();

        $query['site_id'] = $site->id();
        if ($this->siteSettings()->get('browse_attached_items', false)) {
            $query['site_attachments_only'] = true;
        }

        if(!isset($query['sort_by'])) {
            $query['sort_by'] = $content['sort_by'];
        }

        if(!isset($query['sort_order'])) {
            $query['sort_order'] = $content['sort_order'];
        }
                
        $itemSet = Null;
        if ($itemSetId = $this->params('item-set-id')) {
            $itemSetResponse = $this->api()->read('item_sets', $itemSetId);
            $itemSet = $itemSetResponse->getContent();
            $query['item_set_id'] = $itemSetId;
        }

        if(empty($query['per_page'])){
            $sitePerPage = $this->getSiteSets('pagination_per_page');
            $perPage = $this->getSets('pagination_per_page');
            if(!empty($sitePerPage)){
                $query['per_page'] = $sitePerPage;
            }elseif(!empty($perPage)){
                $query['per_page'] = $perPage;
            }else{
                $query['per_page'] = 25;
            }
        }
        $query['limit'] = $query['per_page'];
        if(empty($query['page'])){
            $query['page'] = 1;
            $query['offset'] = 0;
        }else{
            $query['offset'] = $query['page'] * $query['limit'];
        }
        
        $response = $this->api()->search('items', $query);
        $items = $response->getContent();

        if(!empty($query['model']) && $query['model'] == 'json'){
            return new JsonModel([
                'browse' => $browse,
                'response' => $response,
            ]);
        }
        $this->paginator($response->getTotalResults());
        $template_path = $this->getBrowseTemplatePath();
        $view = new ViewModel;
        $view->setVariable('query', $query);
        $view->setVariable('site', $site);
        $view->setVariable('items', $items);
        $view->setVariable('itemSet', $itemSet);
        $view->setVariable('resources', $items);
        $view->setVariable('title', $title);
        $view->setVariable('template_path', $template_path);
        $view->setTemplate($template_path.'/default');
        return $view;

    }

    private function valuesItemsView($query = [], $browse = Null)
    {

        if(is_array($browse)){
            $content = $browse['content'];
            $title = $browse['label'];
        }elseif(is_object($browse)){
            $content = $browse->content();
            $title = $browse->label();
        }else{
            $content = ['sort_by' => Null, 'sort_order' => $this->getConf('browser_default_sort_order')];
            $title = 'Browse'; // @translate
        }

        if(!empty($content['property'])){
            $this->browse()->setDefaults('items');
            $easyMeta = $this->easyMeta();
            $site = $this->currentSite();
            $query['sort_by'] = $content['property'];
            if(empty($query['per_page'])){
                $sitePerPage = $this->getSiteSets('pagination_per_page');
                $perPage = $this->getSets('pagination_per_page');
                if(!empty($sitePerPage)){
                    $query['per_page'] = $sitePerPage;
                }elseif(!empty($perPage)){
                    $query['per_page'] = $perPage;
                }else{
                    $query['per_page'] = 25;
                }
            }
            $query['site_id'] = $site->id();
            if ($this->siteSettings()->get('browse_attached_items', false)) {
                $query['site_attachments_only'] = true;
            }
            if(!isset($query['sort_order'])) {
                $query['sort_order'] = $content['sort_order'];
            }

            $itemSet = Null;
            if ($itemSetId = $this->params('item-set-id')) {
                $itemSetResponse = $this->api()->read('item_sets', $itemSetId);
                $itemSet = $itemSetResponse->getContent();
                $query['item_set_id'] = $itemSetId;
            }

            $propertyIds = $easyMeta->propertyIds($content['property']);

            $response = $this->listDataForProperties($propertyIds, $query);
            // $response = $this->api()->search('items', $query);
            $this->paginator($response['total']);
            if(!empty($query['model']) && $query['model'] == 'json'){
                return new JsonModel([
                    'browse' => $browse,
                    'propertyIds' => $propertyIds,
                    'response' => $response,
                ]);
            }

            $template_path = $this->getBrowseTemplatePath();
            $settings['alphabet_cyrillic'] = mb_str_split($this->getSets('siteaddon_alphabet_cyrillic'));
            $view = new ViewModel;
            $view->setVariable('query', $query);
            $view->setVariable('site', $site);
            $view->setVariable('values', $response['content']);
            $view->setVariable('counts', $response['counts']);
            $view->setVariable('settings', $settings);
            $view->setVariable('itemSet', $itemSet);
            $view->setVariable('property', $content['property']);
            $view->setVariable('propertyIds', $propertyIds);
            $view->setVariable('title', $title);
            $view->setVariable('template_path', $template_path);
            $view->setTemplate($template_path.'/values');
            return $view;

        }else{
            return False;
        }

    }

    /**
     * Get the list of used values for a list of properties, the total for each
     * one and the first item.
     *
     * @param int[] $propertyIds
     */
    private function listDataForProperties(array $propertyIds, array $query)
    {
        if (empty($propertyIds)) {
            return [];
        }

        $qb = $this->getConnection()->createQueryBuilder();
        $expr = $qb->expr();

        $qb
            // "Distinct" avoids to count duplicate values in properties in a
            // resource: we count resources, not properties.
            // ->distinct()
            ->from('value', 'value')
            ->where($expr->eq('value.property_id', ':properties'))
            ->setParameter('properties', $propertyIds, Connection::PARAM_INT_ARRAY)
            ->groupBy('val')
        ;

        // This filter is used by properties only and normally already included
        // in the select, but it allows to simplify it.
        // $mainTypes = [
            // 'value' => 'value.value',
            // Output the linked resource title, not the linked resource id.
            // 'resource' => 'value_resource.title',
            // 'resource' => 'value.value_resource_id',
            // 'uri' => 'value.uri',
        // ];
        // if ($this->optionsCurrent['filters']['main_types']) {
        //     $mainTypes = array_intersect_key($mainTypes, $this->optionsCurrent['filters']['main_types']);
        // }

        // The values should be distinct for each type.
        // Join resource only when needed: visibility filtering (non-admin) or
        // resource type filtering.
        // $table = 'item';
        // $needsResourceJoin = $table || !$this->getAcl()->userIsAllowed(\Omeka\Entity\Resource::class, 'view-all');
        // $needsLinkedJoin = isset($mainTypes['resource']);
        // if ($needsResourceJoin) {
        //     $qb->innerJoin('value', 'resource', 'resource', $expr->eq('resource.id', 'value.resource_id'));
        //     if ($table) {
        //         $qb->innerJoin('value', $table, 'vrs', $expr->eq('vrs.id', 'value.resource_id'));
        //     }
        // }
        // if ($needsLinkedJoin) {
        //     // The linked resource may be of any type.
        //     $qb->leftJoin('value', 'resource', 'value_resource', $expr->eq('value_resource.id', 'value.value_resource_id'));
        // }
        // $mainTypesString = count($mainTypes) === 1 ? reset($mainTypes) : 'COALESCE(' . implode(', ', $mainTypes) . ')';

        // $countsTypesString = count($mainTypes) === 1 ? reset($mainTypes) : 'UPPER(COALESCE( LEFT(TRIM(' . implode('), 1), LEFT(TRIM(', $mainTypes) . '), 1)))';

        // $countColumn = $needsResourceJoin ? 'resource.id' : 'value.resource_id';

        $countsQb = clone $qb;

        $countsQb->select("UPPER(LEFT(TRIM(value.value), 1)) AS val");
        $countsQb->addSelect("COUNT(value.value) AS total");
        $r['counts'] = $countsQb->execute()->fetchAllAssociative();

        // $r['total'] = array_sum(array_column($r['counts'], 'total'));

        // if (!empty($this->optionsCurrent['locale'])) {
        //     $qb->select($val = 'value.value AS val')
        //         ->andWhere($expr->in('value.lang', ':locales'))
        //         ->setParameter('locales', $this->optionsCurrent['locale'], Connection::PARAM_STR_ARRAY);
        // } else {
            $qb->select("value.value AS val");
        // }

        if(!empty($query['begin'])){
            $qb->andWhere($expr->like('value.value', "'{$query['begin']}%'"));
        }

        $countQb = clone $qb;       
        $contentCount = $countQb->execute()->fetchAllAssociative();
        $r['total'] = count($contentCount);
    
        $qb->addSelect("COUNT(value.resource_id) AS total");
        $qb->orderBy('val', $query['sort_order']);
        $this->limitQuery($qb, $query);
        // $r['maxResults'] = $qb->getMaxResults();
        // $r['firstResult'] = $qb->getFirstResult();
        
        $r['content'] = $qb->execute()->fetchAllAssociative();
        // $r['total'] = count($r['content']);

        if($this->isAppDevMode()){
            $r['counts_SQL'] = $countsQb->getSQL();
            // $r['total_SQL'] = $countQb->getSQL();
            $r['content_SQL'] = $qb->getSQL();
        }
        return $r;

    }

    public function limitQuery(QueryBuilder $qb, array $query)
    {

        $query['limit'] = $query['per_page'];
        if(empty($query['page'])){
            $query['page'] = 1;
            $query['offset'] = 0;
        }else{
            $query['offset'] = intval($query['page']) * intval($query['limit']);
        }       

        if (is_numeric($query['page'])) {
            $paginator = $this->getServiceLocator()->get('Omeka\Paginator');
            $paginator->setCurrentPage($query['page']);
            if (is_numeric($query['per_page'])) {
                $paginator->setPerPage($query['per_page']);
            }
            $qb->setMaxResults($paginator->getPerPage());
            $qb->setFirstResult($paginator->getOffset());
            return;
        }
        if (is_numeric($query['limit'])) {
            $qb->setMaxResults($query['limit']);
        }
        if (is_numeric($query['offset'])) {
            $qb->setFirstResult($query['offset']);
        }
    }

}
