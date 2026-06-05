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

}
