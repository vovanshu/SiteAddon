<?php declare(strict_types=1);
namespace CrawlersOptimizer\Controller\Site;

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
use CrawlersOptimizer\TraitGeneral;

class BrowseController extends AbstractActionController
{
    use TraitGeneral;

    // protected $optionsCurrent = [];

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

        $action = $routeMatch->getParam('action', 'not-found');
        $method = static::getMethodFromAction($action);

        $query = $this->params()->fromQuery();
        $request = $this->getRequest();

        $browses = $this->api()->search('browses', ['name' => $action, 'active' => true])->getContent();
        if (!empty($browses[0])) {
            $browse = $browses[0];
            $properies = False;
            $query['sort_by_default'] = Null;
            $query['sort_order_default'] = 'asc';
            $method = $browse->type().'ItemsView';
            if (method_exists($this, $method)) {
                $content = $browse->content();
                if(!empty($content['properities'])){
                    $properies = $content['properities'];
                }
                if(!empty($content['sort_by'])){
                    $query['sort_by_default'] = $content['sort_by'];
                }
                if(!empty($content['sort_order'])){
                    $query['sort_order_default'] = $content['sort_order'];                    
                }
                $actionResponse = $this->$method($query, $browse->label(), $properies);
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

        $e->setResult($actionResponse);

        return $actionResponse;

    }

    public function indexAction($query = [])
    {

        $query['sort_by_default'] = Null;
        $query['sort_order_default'] = 'asc';
        return $this->defaultItemsView($query, 'Items');

    }

    private function defaultItemsView($query = [], $title, $properties = False)
    {

        $this->browse()->setDefaults('items');

        $site = $this->currentSite();

        $query['site_id'] = $site->id();
        if ($this->siteSettings()->get('browse_attached_items', false)) {
            $query['site_attachments_only'] = true;
        }

        if(!isset($query['sort_by'])) {
            $query['sort_by'] = $query['sort_by_default'];
        }

        if(!isset($query['sort_order'])) {
            $query['sort_order'] = $query['sort_order_default'];
        }
                
        $itemSet = Null;
        if ($itemSetId = $this->params('item-set-id')) {
            $itemSetResponse = $this->api()->read('item_sets', $itemSetId);
            $itemSet = $itemSetResponse->getContent();
            $query['item_set_id'] = $itemSetId;
        }

        $view = new ViewModel;

        $query['limit'] = $query['per_page'] = 25;
        if(empty($query['page'])){
            $query['page'] = 1;
            $query['offset'] = 0;
        }else{
            $query['offset'] = $query['page'] * $query['limit'];
        }
        
        $response = $this->api()->search('items', $query);
        $this->paginator($response->getTotalResults());
        $items = $response->getContent();
        $view->setVariable('query', $query);
        $view->setVariable('site', $site);
        $view->setVariable('items', $items);
        $view->setVariable('itemSet', $itemSet);
        $view->setVariable('resources', $items);
        $view->setVariable('title', $title);
        $view->setTemplate($this->getSiteSets('crawlersoptimizer_template_path').'/default');
        return $view;

    }

    private function valuesItemsView($query = [], $title, $properties = False)
    {

        if(!empty($properties)){
            $this->browse()->setDefaults('items');

            $easyMeta = $this->easyMeta();

            $site = $this->currentSite();

            $query['sort_by'] = $properties;

            $query['site_id'] = $site->id();
            if ($this->siteSettings()->get('browse_attached_items', false)) {
                $query['site_attachments_only'] = true;
            }

            if(!isset($query['sort_order'])) {
                $query['sort_order'] = $query['sort_order_default'];
            }

            $itemSet = Null;
            if ($itemSetId = $this->params('item-set-id')) {
                $itemSetResponse = $this->api()->read('item_sets', $itemSetId);
                $itemSet = $itemSetResponse->getContent();
                $query['item_set_id'] = $itemSetId;
            }


            $propertyIds = $easyMeta->propertyIds($properties);

            $response = $this->listDataForProperties($propertyIds, $query);
            // $response = $this->api()->search('items', $query);
            $this->paginator($response['total']);
            // $items = $response->getContent();
            // return new JsonModel([
            //     'propertyIds' => $propertyIds,
            //     'response' => $response,
            // ]);

            $view = new ViewModel;
            $view->setVariable('query', $query);
            $view->setVariable('site', $site);
            $view->setVariable('values', $response['content']);
            $view->setVariable('itemSet', $itemSet);
            $view->setVariable('properties', $properties);
            $view->setVariable('propertyIds', $propertyIds);
            $view->setVariable('title', $title);
            $view->setTemplate($this->getSiteSets('crawlersoptimizer_template_path').'/values');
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
    protected function listDataForProperties(array $propertyIds, array $query)
    {
        if (empty($propertyIds)) {
            return [];
        }

        $qb = $this->getConnection()->createQueryBuilder();
        $expr = $qb->expr();

        $qb
            // "Distinct" avoids to count duplicate values in properties in a
            // resource: we count resources, not properties.
            ->distinct()
            ->from('value', 'value')
            ->where($expr->in('value.property_id', ':properties'))
            ->setParameter('properties', $propertyIds, Connection::PARAM_INT_ARRAY)
            ->groupBy('val')
        ;

        // This filter is used by properties only and normally already included
        // in the select, but it allows to simplify it.
        $mainTypes = [
            'value' => 'value.value',
            // Output the linked resource title, not the linked resource id.
            'resource' => 'value_resource.title',
            // 'resource' => 'value.value_resource_id',
            'uri' => 'value.uri',
        ];
        // if ($this->optionsCurrent['filters']['main_types']) {
        //     $mainTypes = array_intersect_key($mainTypes, $this->optionsCurrent['filters']['main_types']);
        // }

        // The values should be distinct for each type.
        // Join resource only when needed: visibility filtering (non-admin) or
        // resource type filtering.
        $table = 'item';
        $needsResourceJoin = $table
            || !$this->getAcl()->userIsAllowed(\Omeka\Entity\Resource::class, 'view-all');
        $needsLinkedJoin = isset($mainTypes['resource']);
        if ($needsResourceJoin) {
            $qb->innerJoin('value', 'resource', 'resource', $expr->eq('resource.id', 'value.resource_id'));
            if ($table) {
                $qb->innerJoin('value', $table, 'vrs', $expr->eq('vrs.id', 'value.resource_id'));
            }
        }
        if ($needsLinkedJoin) {
            // The linked resource may be of any type.
            $qb->leftJoin('value', 'resource', 'value_resource', $expr->eq('value_resource.id', 'value.value_resource_id'));
        }
        $mainTypesString = count($mainTypes) === 1 ? reset($mainTypes) : 'COALESCE(' . implode(', ', $mainTypes) . ')';

        // } elseif (!empty($this->optionsCurrent['first_digits'])) {
        //     // Extract first digits (year) from values like "2014-10-12" -> "2014".
        //     // For negative years like "-500-10-12", we need special handling since
        //     // SUBSTRING_INDEX("-500-10-12", "-", 1) returns empty string.
        //     // Filter to only include values starting with digits or minus sign.
        //     $yearExpr = "CASE WHEN $mainTypesString LIKE '-%' "
        //         . "THEN -1 * CAST(SUBSTRING_INDEX(SUBSTRING($mainTypesString, 2), '-', 1) AS SIGNED) "
        //         . "ELSE CAST(SUBSTRING_INDEX($mainTypesString, '-', 1) AS SIGNED) END";
        //     $firstDigitsN = is_int($this->optionsCurrent['first_digits'])
        //         ? $this->optionsCurrent['first_digits'] : 0;
        //     if ($firstDigitsN >= 1) {
        //         // Truncate to N leading digits, preserving sign for negative years.
        //         $firstDigitsExpr = "CASE WHEN ($yearExpr) < 0 "
        //             . "THEN -1 * CAST(LEFT(CAST(-1 * ($yearExpr) AS CHAR), $firstDigitsN) AS SIGNED) "
        //             . "ELSE CAST(LEFT(CAST(($yearExpr) AS CHAR), $firstDigitsN) AS SIGNED) END";
        //     } else {
        //         $firstDigitsExpr = $yearExpr;
        //     }
        //     if ($this->optionsCurrent['locale']) {
        //         $qb
        //             ->select(
        //                 $val = $this->supportAnyValue
        //                     ? "ANY_VALUE($firstDigitsExpr) AS val"
        //                     : "$firstDigitsExpr AS val"
        //             )
        //             ->andWhere($expr->in('value.lang', ':locales'))
        //             ->andWhere("$mainTypesString REGEXP '^-?[0-9]'")
        //             ->setParameter('locales', $this->optionsCurrent['locale'], Connection::PARAM_STR_ARRAY)
        //         ;
        //     } else {
        //         $qb
        //             ->select(
        //                 $val = $this->supportAnyValue
        //                     ? "ANY_VALUE($firstDigitsExpr) AS val"
        //                     : "$firstDigitsExpr AS val"
        //             )
        //             ->andWhere("$mainTypesString REGEXP '^-?[0-9]'")
        //         ;
        //     }
        // } else {
            // if (!empty($this->optionsCurrent['locale'])) {
            //     $qb->select($val = 'value.value AS val')
            //         ->andWhere($expr->in('value.lang', ':locales'))
            //         ->setParameter('locales', $this->optionsCurrent['locale'], Connection::PARAM_STR_ARRAY);
            // } else {
                $qb->select("$mainTypesString AS val");
            // }
        // }

        $countColumn = $needsResourceJoin ? 'resource.id' : 'value.resource_id';
        $qb->addSelect("COUNT($countColumn) AS total");
        
        $countQb = clone $qb;
        $contentCount = $countQb->execute()->fetchAllAssociative();
        $r['total'] = count($contentCount);
    
        $qb->orderBy('val', $query['sort_order']);
        $this->limitQuery($qb, $query);
        // $r['maxResults'] = $qb->getMaxResults();
        // $r['firstResult'] = $qb->getFirstResult();
        $r['content'] = $qb->execute()->fetchAllAssociative();

        return $r;

    }

    public function limitQuery(QueryBuilder $qb, array $query)
    {

        $query['limit'] = $query['per_page'] = 25;
        if(empty($query['page'])){
            $query['page'] = 1;
            $query['offset'] = 0;
        }else{
            $query['offset'] = $query['page'] * $query['limit'];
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
