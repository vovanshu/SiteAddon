<?php
namespace CrawlersOptimizer\Site\Navigation\Link;

use Omeka\Api\Representation\SiteRepresentation;
use Omeka\Stdlib\ErrorStore;

class CrawlerBrowse implements LinkInterface
{
    public function getName()
    {
        return 'Crawler Browse'; // @translate
    }

    public function getFormTemplate()
    {
        return 'common/navigation-link-form/crawler-browse';
    }

    public function isValid(array $data, ErrorStore $errorStore)
    {
        if (!isset($data['id']) || !is_numeric($data['id'])) {
            $errorStore->addError('o:navigation', 'Invalid navigation: page link missing page ID');
            return false;
        }
        return true;
    }

    public function getLabel(array $data, SiteRepresentation $site)
    {
        if (isset($data['label']) && '' !== trim($data['label'])) {
            return $data['label'];
        }

        $pages = $site->pages();
        if (!isset($pages[$data['id']])) {
            $translator = $site->getServiceLocator()->get('MvcTranslator');
            return $translator->translate('[Missing Page]'); // @translate
        }
        return $pages[$data['id']]->title();
    }

    public function toZend(array $data, SiteRepresentation $site)
    {
        $pages = $site->pages();

        // Handle an invalid page.
        if (!isset($pages[$data['id']])) {
            $fallback = new Fallback('page');
            return $fallback->toZend($data, $site);
        }
        $sitePage = $pages[$data['id']];

        return [
            'route' => 'crawlers-optimizer-browse',
            'params' => [
                'site-slug' => $site->slug(),
                'action' => $sitePage->slug(),
            ],
        ];
    }

    public function toJstree(array $data, SiteRepresentation $site)
    {
        $pages = $site->pages();
        $isPublic = (isset($pages[$data['id']])) ? $pages[$data['id']]->isPublic() : null;
        return [
            'label' => $data['label'],
            'id' => $data['id'],
            'is_public' => $isPublic,
        ];
    }

}
