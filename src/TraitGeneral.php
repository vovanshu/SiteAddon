<?php

namespace CrawlersOptimizer;

require_once __DIR__ . '/TraitCommon.php';

use Omeka\Permissions\Acl;
use CrawlersOptimizer\TraitCommon;

trait TraitGeneral
{

    use TraitCommon;

    protected $FilterAllowEmpty = [];

    public function memFilterAllowEmpty($allowedEmpty = False)
    {

        if(!empty($allowedEmpty)){
            $this->FilterAllowEmpty = array_merge_recursive($this->FilterAllowEmpty, $allowedEmpty);
        }
        return $this->FilterAllowEmpty;

    }

    public function getBrowseTemplatePath()
    {

        $global = $this->getSets('crawlersoptimizer_browse_template_path');
        $slug = $this->getStatus()->getRouteParam('site-slug');
        $siteID = $this->getSiteID($slug);
        return $this->getSiteSettings()->get('crawlersoptimizer_browse_template_path', $global, $siteID);

    }

    public function getItSets($name)
    {

        $global = $this->getSets($name);
        $slug = $this->getStatus()->getRouteParam('site-slug');
        $siteID = $this->getSiteID($slug);
        if(!empty($siteID)){
            return $this->getSiteSettings()->get($name, $global, $siteID);
        }
        return $global;

    }

}
