<?php declare(strict_types=1);

namespace CrawlersOptimizer\Api\Adapter;

use Doctrine\ORM\QueryBuilder;
use Omeka\Api\Adapter\AbstractEntityAdapter;
use Omeka\Api\Request;
use Omeka\Entity\EntityInterface;
use Omeka\Stdlib\ErrorStore;
use Omeka\Stdlib\Message;
use CrawlersOptimizer\Api\Representation\BrowsesRepresentation;
use CrawlersOptimizer\Entity\Browses;
use CrawlersOptimizer\TraitGeneral;

class BrowsesAdapter extends AbstractEntityAdapter
{
    // use QueryBuilder;
    use TraitGeneral;

    protected $sortFields = [
        'name' => 'name',
        'label' => 'label',
    ];

    protected $scalarFields = [
        'id' => 'id',
        'name' => 'name',
        'label' => 'label',
        'active' => 'active',
        'type' => 'type',
        'content' => 'content',
    ];

    public function getResourceName()
    {
        return 'browses';
    }

    public function getRepresentationClass()
    {
        return BrowsesRepresentation::class;
    }

    public function getEntityClass()
    {
        return Browses::class;
    }

    public function buildQuery(QueryBuilder $qb, array $query): void
    {
        $expr = $qb->expr();

        if (isset($query['name'])) {
            $qb->andWhere($qb->expr()->eq(
                "omeka_root.name",
                $qb->createNamedParameter($query['name'])
            ));
        }

        if (isset($query['active'])) {
            $qb->andWhere($qb->expr()->eq(
                "omeka_root.active",
                $qb->createNamedParameter($query['active'])
            ));
        }

    //     if (isset($query['comment'])) {
    //         $this->buildQueryValuesItself($qb, $query['comment'], 'comment');
    //     }

    //     // All roles for these entities ("OR"). If multiple, mixed with "AND",
    //     // so, for mixed resources, use "resource_id".
    //     $mapResourceTypes = [
    //         'user_id' => User::class,
    //         'resource_id' => Resource::class,
    //         'item_set_id' => ItemSet::class,
    //         'item_id' => Item::class,
    //         'media_id' => Media::class,
    //     ];
    //     $subQueryKeys = array_intersect_key($mapResourceTypes, $query);
    //     foreach ($subQueryKeys as $queryKey => $resourceType) {
    //         if ($queryKey === 'user_id') {
    //             $roleEntity = RoleUser::class;
    //             $roleEntityColumn = 'user';
    //         } else {
    //             $roleEntity = RoleResource::class;
    //             $roleEntityColumn = 'resource';
    //         }
    //         $entities = is_array($query[$queryKey]) ? $query[$queryKey] : [$query[$queryKey]];
    //         $entities = array_filter($entities, 'is_numeric');
    //         if (empty($entities)) {
    //             continue;
    //         }
    //         $roleEntityAlias = $this->createAlias();
    //         $entityAlias = $this->createAlias();
    //         $qb
    //             // Note: This query may be used if the annotation is set in
    //             // core on Resource. In place, the relation is recreated.
    //             // ->innerJoin(
    //             //     $alias . ($queryKey === 'user_id' ?  '.users' : '.resources'),
    //             //     $entityAlias, 'WITH',
    //             //     $expr->in("$entityAlias.id", $this->createNamedParameter($qb, $entities))
    //             // );
    //             ->innerJoin(
    //                 $roleEntity,
    //                 $roleEntityAlias,
    //                 'WITH',
    //                 $expr->andX(
    //                     $expr->eq($roleEntityAlias . '.role', 'omeka_root.id'),
    //                     $expr->in(
    //                         $roleEntityAlias . '.' . $roleEntityColumn,
    //                         $this->createNamedParameter($qb, $entities)
    //                     )
    //                 )
    //             );
    //         // This check avoids bad result for bad request mixed ids.
    //         if (!in_array($queryKey, ['user_id', 'resource_id'])) {
    //             $resourceAlias = $this->createAlias();
    //             $qb
    //                 ->innerJoin(
    //                     $resourceType,
    //                     $resourceAlias,
    //                     'WITH',
    //                     $expr->eq(
    //                         $roleEntityAlias . '.resource',
    //                         $resourceAlias . '.id'
    //                     )
    //                 );
    //         }
    //     }

    //     if (array_key_exists('resource_type', $query)) {
    //         $mapResourceTypes = [
    //             'users' => User::class,
    //             'resources' => Resource::class,
    //             'item_sets' => ItemSet::class,
    //             'items' => Item::class,
    //             'media' => Media::class,
    //         ];
    //         if (isset($mapResourceTypes[$query['resource_type']])) {
    //             $entityJoinClass = $query['resource_type'] === 'users'
    //                 ? RoleUser::class
    //                 : RoleResource::class;
    //             $entityJoinAlias = $this->createAlias();
    //             $qb
    //                 ->innerJoin(
    //                     $entityJoinClass,
    //                     $entityJoinAlias,
    //                     'WITH',
    //                     $expr->eq(
    //                         "$entityJoinAlias.role",
    //                         'omeka_root'
    //                     )
    //                 );
    //             if (!in_array($query['resource_type'], ['users', 'resources'])) {
    //                 $entityAlias = $this->createAlias();
    //                 $qb
    //                     ->innerJoin(
    //                         $mapResourceTypes[$query['resource_type']],
    //                         $entityAlias,
    //                         'WITH',
    //                         $expr->eq(
    //                             $entityJoinClass . '.resource',
    //                             $entityAlias . '.id'
    //                         )
    //                     );
    //             }
    //         } elseif ($query['resource_type'] !== '') {
    //             $qb
    //                 ->andWhere('1 = 0');
    //         }
    //     }
    }

    public function sortQuery(QueryBuilder $qb, array $query): void
    {
        parent::sortQuery($qb, $query);
    }

    public function hydrate(Request $request, EntityInterface $entity, ErrorStore $errorStore): void
    {

        if ($this->shouldHydrate($request, 'o:name')) {
            $name = $request->getValue('o:name');
            if (!empty($name)) {
                $name = trim($name);
                $name = htmlspecialchars($name);
                $entity->setName($name);
            }
        }
        if ($this->shouldHydrate($request, 'o:label')) {
            $label = $request->getValue('o:label');
            if (!empty($label)) {
                $label = trim($label);
                $label = htmlspecialchars($label);
                $label = mb_substr($label, 0, 100);
                // $label = addslashes($label);
                $entity->setLabel($label);
            }
        }

        if ($this->shouldHydrate($request, 'o:active')) {
            $active = (bool) $request->getValue('o:active', $entity->getActive());
            // if ($active !== $entity->getActive()) {
                $entity->setActive($active);
            // }
        }

        if ($this->shouldHydrate($request, 'o:type')) {
            $type = $request->getValue('o:type', $entity->getType());
            $entity->setType($type);
        }

        if ($this->shouldHydrate($request, 'o:content')) {
            $options = $request->getValue('o:content');
            $entity->setContent($options);
        }

    }

    public function validateRequest(Request $request, ErrorStore $errorStore): void
    {
        $data = $request->getContent();
        if (array_key_exists('o:name', $data)) {
            $this->validateName($data['o:name'], $errorStore);
        }
    }

    public function validateEntity(EntityInterface $entity, ErrorStore $errorStore): void
    {
        $name = $entity->getName();
        $this->validateName($name, $errorStore);
        if (!$this->isUnique($entity, ['name' => $name])) {
            $errorStore->addError('o:name', new Message(
                'The name "%s" is already taken.', // @translate
                $name
            ));
        }
    }

    /**
     * Validate a name.
     *
     * @param string $name
     * @param ErrorStore $errorStore
     * @return bool
     */
    protected function validateName($name, ErrorStore $errorStore): bool
    {

        $result = true;
        $sanitized = $this->sanitizeLightString($name);
        if (is_string($name) && $sanitized !== '') {
            $name = $sanitized;
            $sanitized = $this->sanitizeString($sanitized);
            if ($name !== $sanitized) {
                $errorStore->addError('o:name', new Message(
                    'The name "%s" contains forbidden characters.', // @translate
                    $name
                ));
                $result = false;
            }
            if (preg_match('~^[\d]+$~', $name)) {
                $errorStore->addError('o:name', 'A name can’t contain only numbers.'); // @translate
                $result = false;
            }
            $reserved = [
                'index', 'browse'
            ];
            if (in_array(strtolower($name), $reserved)) {
                $errorStore->addError('o:name', 'A name cannot be a reserved word.'); // @translate
                $result = false;
            }
        } else {
            $errorStore->addError('o:name', 'A name cannot be empty.'); // @translate
            $result = false;
        }
        return $result;
    }

    /**
     * Returns a sanitized string.
     *
     * @param string $string The string to sanitize.
     * @return string The sanitized string.
     */
    protected function sanitizeString($string): string
    {
        // Quote is allowed.
        $string = strip_tags((string) $string);
        // The first character is a space and "a0" is a no-break space.
        $string = trim($string, " /\\?<>:*%|\"`&;\u{a0}\t\n\r");
        $string = preg_replace('/[\(\{]/', '[', $string);
        $string = preg_replace('/[\)\}]/', ']', $string);
        $string = preg_replace('/[[:cntrl:]\/\\\?<>\*\%\|\"`\&\;#+\^\$\s]/', ' ', $string);
        return trim(preg_replace('/\s+/', ' ', $string));
    }

    /**
     * Returns a light sanitized string.
     *
     * @param string $string The string to sanitize.
     * @return string The sanitized string.
     */
    protected function sanitizeLightString($string): string
    {
        return trim(preg_replace('/\s+/', ' ', (string) $string));
    }

}
