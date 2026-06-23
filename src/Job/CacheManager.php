<?php declare(strict_types=1);

namespace SiteAddon\Job;

use Omeka\Job\AbstractJob;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Tools\SchemaTool;
use SiteAddon\TraitGeneral;

class CacheManager extends AbstractJob
{

    use TraitGeneral;

    public function perform(): void
    {

        $action = $this->getArg('action');
        $cachespace = $this->getArg('cachespace', 'default');
        if($action == 'clear'){
            try {
                $cache = $this->getServiceLocator()->get('CacheManager');
                $cache->storage_init($this->getSets('siteaddon_cache_driver'), $this->getSets('siteaddon_cache_namespace'));
                $result = $cache->clear($cachespace);
                if ($result) {
                    $this->getLogger()->notice('CacheManager - cache clear succes');
                }else{
                    $this->getLogger()->warn('CacheManager - cache clear fail');
                }
            } catch (\Exception $e) {
                $this->getLogger()->err($e->getMessage());
            }
        }

    }

}
