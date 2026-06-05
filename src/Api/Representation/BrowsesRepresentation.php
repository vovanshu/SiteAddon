<?php declare(strict_types=1);

namespace CrawlersOptimizer\Api\Representation;

use Omeka\Api\Representation\AbstractEntityRepresentation;
// use Omeka\Api\Representation\AbstractResourceEntityRepresentation;
// use Omeka\Api\Representation\UserRepresentation;
// use Omeka\Entity\AbstractEntity;
// use RolesManager\Entity\Roles;
// use RolesManager\Entity\Permissions;
// use RolesManager\Entity\RolesPermissions;
// use RolesManager\Common;
use CrawlersOptimizer\TraitGeneral;

/**
 * Role representation.
 */
class BrowsesRepresentation extends AbstractEntityRepresentation
{

    // use Common;
    use TraitGeneral;

    protected $countUsers = [];

    // protected $permissions = [];

    public function getControllerName()
    {
        return 'browses';
    }

    public function getJsonLdType()
    {
        return 'o-module-crawlers-optimizer:Browses';
    }

    public function getJsonLd()
    {
        return [
            'o:id' => $this->id(),
            'o:name' => $this->name(),
            'o:label' => $this->label(),
            'o:active' => $this->active(),
            'o:type' => $this->type(),
            'o:content' => $this->content()
        ];
    }

    public function getReference()
    {
        return new BrowsesReference($this->resource, $this->getAdapter());
    }

    public function id(): int
    {
        return $this->resource->getId();
    }

    public function name(): string
    {
        return $this->resource->getName();
    }

    public function label(): string
    {
        return $this->resource->getLabel();
    }

    public function active(): bool
    {
        return $this->resource->getActive();
    }

    public function type(): string
    {
        return $this->resource->getType();
    }

    public function content(): array
    {
        return $this->resource->getContent();
    }

    public function getEntity()
    {
        return $this->resource;
    }

    public function adminUrl($action = null, $canonical = false)
    {
        $url = $this->getViewHelper('Url');
        return $url(
            'admin/crawlers-optimizer/id',
            [
                'controller' => 'browses',
                'action' => $action ?: 'show',
                'id' => $this->id(),
            ],
            ['force_canonical' => $canonical]
        );
    }

}
