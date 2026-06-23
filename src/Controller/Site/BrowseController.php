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

                    $this->browse()->setDefaults('items');
                    $content = $browse->content();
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
                    $site = $this->currentSite();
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
                    
                    $actionResponse = $this->$method($query, $browse, $content, $browse->label(), $itemSet);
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
       
        $this->browse()->setDefaults('items');
        $query = $this->params()->fromQuery();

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
        if ($this->siteSettings()->get('browse_attached_items', false)) {
            $site = $this->currentSite();
            $query['site_id'] = $site->id();
            $query['site_attachments_only'] = true;
        }
        if(!isset($query['sort_order'])) {
            $query['sort_order'] = $this->getConf('browser_default_sort_order');
        }

        $itemSet = Null;
        if ($itemSetId = $this->params('item-set-id')) {
            $itemSetResponse = $this->api()->read('item_sets', $itemSetId);
            $itemSet = $itemSetResponse->getContent();
            $query['item_set_id'] = $itemSetId;
        }
        
        return $this->defaultItemsView($query, Null, NUll, 'Browse');

    }

    private function defaultItemsView($query = [], $browse = Null, $content = [], $title = 'Browse', $itemSet = Null)
    {
        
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
        $view->setVariable('site', $this->currentSite());
        $view->setVariable('items', $items);
        $view->setVariable('itemSet', $itemSet);
        $view->setVariable('resources', $items);
        $view->setVariable('title', $title);
        $view->setVariable('template_path', $template_path);
        $view->setTemplate($template_path.'/default');
        return $view;

    }

    private function valuesItemsView($query = [], $browse = Null, $content = [], $title = 'Browse', $itemSet = Null)
    {

        if(!empty($content['property'])){
            $easyMeta = $this->easyMeta();
            $query['sort_by'] = $content['property'];
            $propertyId = $easyMeta->propertyId($content['property']);
            $response = $this->listDataForProperties($propertyId, $query);
            $this->paginator($response['total']);
            if(!empty($query['model']) && $query['model'] == 'json'){
                return new JsonModel([
                    'browse' => $browse,
                    'propertyId' => $propertyId,
                    'response' => $response,
                ]);
            }

            $template_path = $this->getBrowseTemplatePath();
            $view = new ViewModel;
            $view->setVariable('query', $query);
            $view->setVariable('site', $this->currentSite());
            $view->setVariable('values', $response['content']);
            $view->setVariable('counts', $response['counts']);
            $view->setVariable('skiplink_pageby', mb_str_split($this->getSets('siteaddon_skiplink_pageby')));            
            $view->setVariable('itemSet', $itemSet);
            $view->setVariable('property', $content['property']);
            $view->setVariable('propertyId', $propertyId);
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
     * @param int $propertyId
     */
    private function listDataForProperties(int $propertyId, array $query)
    {
        if (empty($propertyId)) {
            return [];
        }   

        $qb = $this->getConnection()->createQueryBuilder();
        $expr = $qb->expr();

        $prefixCacheKey = '';
        $qb->from('value', 'value');
        $qb->where($expr->eq('value.property_id', ':propertyId'));
        $qb->setParameter('propertyId', $propertyId);
        $prefixCacheKey .= 'propertyId='.$propertyId.'|';
        if(!$this->getAcl()->userIsAllowed(\Omeka\Entity\Resource::class, 'view-all')){
            $qb->leftJoin('value', 'resource', 'resource', $expr->eq('resource.id', 'value.resource_id'));
            $qb->andWhere($expr->eq('resource.is_public', '1'));
            $prefixCacheKey .= 'isPublic|';
        }
        if(!empty($query['site_id']) && !empty($query['site_attachments_only'])){
            $qb->leftJoin('value', 'item_site', 'item_site', $expr->eq('value.resource_id', 'item_site.item_id'));
            $qb->andWhere($expr->eq('item_site.site_id', ':siteId'));
            $qb->setParameter('siteId', $query['site_id']);
            $prefixCacheKey .= 'siteId='.$query['site_id'].'|';
        }

        $pageby = $this->getSets('siteaddon_skiplink_pageby');   

        $countsQb = clone $qb;

        $countsQb->select("CASE WHEN UPPER(LEFT(TRIM(value.value), 1)) REGEXP '^[$pageby]' THEN UPPER(LEFT(TRIM(value.value), 1)) ELSE '[OTHER]' END AS val");
        $countsQb->addSelect("COUNT(DISTINCT value.value) AS total");
        $countsQb->groupBy("CASE WHEN UPPER(LEFT(TRIM(value.value), 1)) REGEXP '^[$pageby]' THEN UPPER(LEFT(TRIM(value.value), 1)) ELSE '[OTHER]' END");

        $rc = $this->executQuery($prefixCacheKey, $propertyId, $query, $countsQb);
        $r['counts'] = [];
        foreach($rc as $rcv){
            if(isset($rcv['total'])){
                $r['counts'][$rcv['val']] = $rcv['total'];
            }else{
                $r['exists'][] = $rcv['val'];
            }
        }

        $countQb = clone $qb;

        $qb->select("value.value AS val");
        $countQb->select("COUNT(DISTINCT value)");
        if(!empty($query['begin'])){
            if($query['begin'] == '[OTHER]'){
                $qb->andWhere("value.value NOT REGEXP '^[$pageby]'");
                $countQb->andWhere("value.value NOT REGEXP '^[$pageby]'");
            }else{
                $qb->andWhere($expr->like('value.value', "'{$query['begin']}%'"));
                $countQb->andWhere($expr->like('value.value', "'{$query['begin']}%'"));
            }
        }

        $rc = $this->executQuery($prefixCacheKey, $propertyId, $query, $countQb, 'fetchOne');
        $r['total'] = $rc;
    
        $qb->addSelect("COUNT(value.resource_id) AS total");
        $qb->orderBy('val', $query['sort_order']);
        $qb->groupBy('val');

        $this->limitQuery($qb, $query);

        $rc = $this->executQuery($prefixCacheKey, $propertyId, $query, $qb);

        $r['content'] = [];
        foreach($rc as $rcv){
            $r['content'][$rcv['val']] = $rcv['total'];
        }

        if($this->isAppDevMode()){
            $r['counts_SQL'] = $countsQb->getSQL();
            $r['total_SQL'] = $countQb->getSQL();
            $r['content_SQL'] = $qb->getSQL();
        }
        return $r;

    }

    private function executQuery($prefixCacheKey, $propertyId, $query, $qc, $result = 'fetchAllAssociative')
    {

        $keyCache = md5($prefixCacheKey.$qc->getSQL());
        $tags = ['site-'.$query['site_id'], 'SQL_Result', 'browses', 'values-'.$propertyId];
        if($this->getSets('siteaddon_cache_enable') == 'true'){
            $cache = $this->getServiceLocator()->get('CacheManager');
            $cache->storage_init($this->getSets('siteaddon_cache_driver'), $this->getSets('siteaddon_cache_namespace'), $this->getSets('siteaddon_cache_life_time'), 'queries');
            $rc = $cache->get($keyCache, 'queries');
        }
        if(empty($rc)){
            $rc = $qc->execute()->$result();
        }
        if(!empty($rc) && $this->getSets('siteaddon_cache_enable') == 'true'){
            $cache->set($keyCache, $rc, intval($this->getSets('siteaddon_cache_ttl')), $tags, 'queries');
        }
        return $rc;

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

    private function values2ItemsView($query = [], $browse = Null, $content = [], $title = 'Browse', $itemSet = Null)
    {

        if(!empty($content['property'])){
            $easyMeta = $this->easyMeta();
            $query['sort_by'] = $content['property'];
            $propertyId = $easyMeta->propertyId($content['property']);
            $pageby = mb_str_split($this->getSets('siteaddon_skiplink_pageby'));
            $response = $this->listDataForProperties2($propertyId, $query, $pageby);
            $this->paginator($response['total']);
            if(!empty($query['model']) && $query['model'] == 'json'){
                return new JsonModel([
                    'browse' => $browse,
                    'propertyId' => $propertyId,
                    'response' => $response,
                ]);
            }

            $template_path = $this->getBrowseTemplatePath();
            $view = new ViewModel;
            $view->setVariable('query', $query);
            $view->setVariable('site', $this->currentSite());
            $view->setVariable('values', $response['content']);
            $view->setVariable('counts', $response['counts']);
            $view->setVariable('skiplink_pageby', $pageby);
            $view->setVariable('itemSet', $itemSet);
            $view->setVariable('property', $content['property']);
            $view->setVariable('propertyId', $propertyId);
            $view->setVariable('title', $title);
            $view->setVariable('template_path', $template_path);
            $view->setTemplate($template_path.'/values');
            return $view;

        }else{
            return False;
        }

    }

    private function listDataForProperties2(int $propertyId, array $query, $pageby)
    {
        if (empty($propertyId)) {
            return [];
        }

        $r['siteId'] = $query['site_id'];

        // $limit = 24;
        // if(!empty($query['per_page'])){
        $limit = intval($query['per_page']);
        // }
        $page = 1;
        $offset = 0;
        if(!empty($query['page'])){
            $page = intval($query['page']);
            if($page > 1){
                $offset = $page * $limit;
            }
        }
        $max = $offset + $limit;
        // $totalSQL = "SELECT COUNT(DISTINCT v.value) AS total FROM value v JOIN resource r ON r.id = v.resource_id JOIN item_site its ON its.item_id = v.resource_id WHERE v.property_id = $propertyId AND r.is_public = 1 AND its.site_id = {$query['site_id']}";

        // $r['total'] = $conn->prepare($totalSQL)->executeQuery()->fetchOne();

        $SQL = 'SELECT v.value AS val, COUNT(*) AS total';
        $SQL .= ' FROM value v';
        if(!$this->getAcl()->userIsAllowed(\Omeka\Entity\Resource::class, 'view-all')){
            $SQL .= ' JOIN resource r ON r.id = v.resource_id';
        }
        if(!empty($query['site_id']) && !empty($query['site_attachments_only'])){
            $SQL .= ' JOIN item_site its ON its.item_id = v.resource_id';
        }
        $SQL .= ' WHERE v.property_id = '.$propertyId;
        if(!$this->getAcl()->userIsAllowed(\Omeka\Entity\Resource::class, 'view-all')){
            $SQL .= ' AND r.is_public = 1';
        }
        if(!empty($query['site_id']) && !empty($query['site_attachments_only'])){
            $SQL .= ' AND its.site_id = '.$query['site_id'];
        }
        $SQL .= ' GROUP BY val';
        // $SQL .= ' GROUP BY val ORDER BY val ASC';
        // $contentSQL .= " LIMIT {$query['offset']},{$query['limit']};";

        $keyCache = md5($SQL);
        $tags = ['site-'.$query['site_id'], 'SQL_Result', 'browses', 'values-'.$propertyId];
        if($this->getSets('siteaddon_cache_enable') == 'true'){
            $cache = $this->getServiceLocator()->get('CacheManager');
            $cache->storage_init($this->getSets('siteaddon_cache_driver'), $this->getSets('siteaddon_cache_namespace'), $this->getSets('siteaddon_cache_life_time'), 'queries');
            $rc = $cache->get($keyCache, 'queries');
        }
        if(empty($rc)){
            $rc = $this->getConnection()->prepare($SQL)->executeQuery()->fetchAllAssociative();
        }
        if(!empty($rc) && $this->getSets('siteaddon_cache_enable') == 'true'){
            $cache->set($keyCache, $rc, intval($this->getSets('siteaddon_cache_ttl')), $tags, 'queries');
        }

        $r['counts'] = array_fill_keys($pageby, 0);
        $r['counts']['[OTHER]'] = 0;
        $r['content'] = [];
        $i = 0;
        foreach($rc as $v){
            $first = mb_strtoupper(mb_substr(trim($v['val']), 0, 1));
            if(in_array($first, $pageby)){
                // $r['exists'][$first] = true;
                $r['counts'][$first]++;
            }else{
                // $r['exists']['[OTHER]'] = true;
                $r['counts']['[OTHER]']++;
            }
            if(!empty($query['begin'])){
                if($query['begin'] == $first){
                    if($i >= $offset && $i < $max){
                        $r['content'][$v['val']] = $v['total'];
                    }
                    $i++;
                }elseif($query['begin'] == '[OTHER]' && !in_array($first, $pageby)){
                    if($i >= $offset && $i < $max){
                        $r['content'][$v['val']] = $v['total'];
                    }
                    $i++;
                }
            }else{
                if($i >= $offset && $i < $max){
                    $r['content'][$v['val']] = $v['total'];
                }
                $i++;
            }
            
        }
        // if($query['sort_order'] == 'desc'){
        //     krsort($r['content']);
        // }else{
        //     ksort($r['content']);
        // }
        
        // $r['result'] = $rc;
        if(!empty($query['begin'])){
            $r['total'] = $i;
        }else{
            $r['total'] = count($rc);
        }
        
        // unset($rc);

        if($this->isAppDevMode()){
            $r['SQL'] = $SQL;
        }
        return $r;

    }

}
