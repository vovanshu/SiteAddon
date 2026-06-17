<?php
namespace SiteAddon\Site\Navigation\Link;

use Omeka\Api\Representation\SiteRepresentation;
use Omeka\Site\Navigation\Link\LinkInterface;
use Omeka\Stdlib\ErrorStore;

class Browses implements LinkInterface
{
    public function getName()
    {
        return 'Browses'; // @translate
    }

    public function getFormTemplate()
    {
        return 'common/navigation-link-form/browses';
    }

    public function isValid(array $data, ErrorStore $errorStore)
    {
        return true;
    }

    public function getLabel(array $data, SiteRepresentation $site)
    {
        if (isset($data['label']) && '' !== trim($data['label'])) {
            return $data['label'];
        }
        $browse = $site->getServiceLocator()->get('Omeka\ApiManager')->read('browses', $data['browse'])->getContent();
        $translator = $site->getServiceLocator()->get('MvcTranslator');
        if (!empty($browse)) {
            return $translator->translate($browse->label());
        }
        return $translator->translate('[Missing Browse]'); // @translate
        
    }

    public function toZend(array $data, SiteRepresentation $site)
    {
        $browse = $site->getServiceLocator()->get('Omeka\ApiManager')->read('browses', $data['browse'])->getContent();
        return [
            'route' => 'site/site-addon-browse',
            'params' => [
                'site-slug' => $site->slug(),
                'action' => $browse->name(),
            ],
        ];
    }

    public function toJstree(array $data, SiteRepresentation $site)
    {
        return [
            'label' => $data['label'],
            'browse' => $data['browse'],
        ];
    }

}
