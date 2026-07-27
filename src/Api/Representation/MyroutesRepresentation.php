<?php declare(strict_types=1);

namespace SiteAddon\Api\Representation;

use Omeka\Api\Representation\AbstractEntityRepresentation;
use SiteAddon\TraitGeneral;

/**
 * Role representation.
 */
class MyroutesRepresentation extends AbstractEntityRepresentation
{

    // use Common;
    use TraitGeneral;

    public function getControllerName()
    {
        return 'myroutes';
    }

    public function getJsonLdType()
    {
        return 'o-module-site-addon:Myrotes';
    }

    public function getJsonLd()
    {
        return [
            'o:id' => $this->id(),
            'o:name' => $this->name(),
            'o:active' => $this->active(),
            'o:type' => $this->type(),
            'o:content' => $this->content()
        ];
    }

    public function id(): int
    {
        return $this->resource->getId();
    }

    public function name(): string
    {
        return $this->resource->getName();
    }

    public function active(): bool
    {
        return $this->resource->getActive();
    }

    public function type(): string
    {
        return $this->resource->getType();
    }

    public function content($name = Null)
    {
        
        $rc = $this->resource->getContent();
        if(!empty($name)){
            if(!empty($rc[$name])){
                return $rc[$name];
            }else{
                return Null;
            }
        }else{
            return $rc;
        }
        
    }

    public function state()
    {

        $rcv = $this->getCustomConfigsVal('myroutes', $this->name());
        if($this->active() && !empty($rcv)){
            return 'Enabled'; // @translate
        }elseif(!$this->active() && !empty($rcv)){
            return 'Enabled but no active'; // @translate
        }elseif($this->active() && empty($rcv)){
            return 'Active but disabled'; // @translate
        }
        return 'Disabled'; // @translate
    }

    public function getEntity()
    {
        return $this->resource;
    }

    public function adminUrl($action = null, $canonical = false)
    {
        $url = $this->getViewHelper('Url');
        return $url(
            'admin/site-addon/id',
            [
                'controller' => $this->getControllerName(),
                'action' => $action ?: 'show',
                'id' => $this->id(),
            ],
            ['force_canonical' => $canonical]
        );
    }

}
