<?php declare(strict_types=1);

namespace CrawlersOptimizer\Job;

use Omeka\Job\AbstractJob;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Tools\SchemaTool;
use CrawlersOptimizer\TraitGeneral;

class CacheStorageFileSystem extends AbstractJob
{

    use TraitGeneral;

    public function perform(): void
    {

        if($this->getSets('crawlersoptimizer_cache_enable') == 'true'){          
            $action = $this->getArg('action');
            if($action == 'put'){
                $filename = $this->getArg('filename');
                $content = $this->getArg('content');                
                try {
                    $result = file_put_contents($filename, $content);
                    // if ($result) {
                        // $this->getLogger()->notice($result);
                    // }
                } catch (\Exception $e) {
                    $this->getLogger()->err($e->getMessage());
                }
            }elseif($action == 'purge'){
                try {
                    $cacheStorage = $this->getSets('crawlersoptimizer_cache_storage');
                    $this->getLogger()->notice('Cache Purge for: '.$cacheStorage);
                    $cache = $this->getServiceLocator()->get($cacheStorage);
                    $result = $cache->purgeCache();
                    if ($result) {
                        $this->getLogger()->notice($result);
                    }
                } catch (\Exception $e) {
                    $this->getLogger()->err($e->getMessage());
                }
            }
            
        }

    }

}
