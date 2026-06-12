<?php declare(strict_types=1);

namespace CrawlersOptimizer\Mvc\Controller\Plugin;

use Laminas\Mvc\Controller\Plugin\AbstractPlugin;
use CrawlersOptimizer\TraitGeneral;

class CacheStorageFileSystem extends AbstractPlugin
{

    use TraitGeneral;

    protected $cacheName;

    protected $cacheDir;

    public function __construct($serviceLocator, $requestedName = Null, ?array $options = null)
    {
        $this->setServiceLocator($serviceLocator);
        $this->cacheDir = OMEKA_PATH.'/cache';
    }
    
    public function __invoke()
    {
        return $this;
    }

    private function prepCacheKey($request)
    {
        $cacheName = $request->getUri().'|';
        $cacheName .= var_export($request->getPost(), True).'|';
        $cacheName .= var_export($request->getQuery(), True);
        return md5($cacheName);

    }

    public function putCache($request, $content)
    {

        $path = $request->getUri()->getPath();
        if(!file_exists($this->cacheDir.$path)){
            mkdir($this->cacheDir.$path, 0755, true);
        }
        if(!file_exists($this->cacheDir.'/.htaccess')){
            // file_put_contents();
            $this->putFileContent($this->cacheDir.'/.htaccess', "
<IfModule mod_authz_core.c>
    Require all denied
</IfModule>
<IfModule !mod_authz_core.c>
    Order Allow,Deny
    Deny from all
</IfModule>
");
        }
        if(file_exists($this->cacheName)){
            $ttl = $this->getSets('crawlersoptimizer_cache_ttl');
            if($ttl > 0){
                $fileStat = stat($this->cacheName);
                if($fileStat['mtime'] < time() - $ttl){
                    // file_put_contents($this->cacheName, $contetnt);
                    $this->putFileContent($this->cacheName, $content);
                }    
            }
        }else{
            // file_put_contents($this->cacheName, $contetnt);
            $this->putFileContent($this->cacheName, $content);
        }
        
    }

    private function putFileContent($filename, $content)
    {
        
        $jobDispatcher = $this->getServiceLocator()->get('Omeka\JobDispatcher');
        $params = [
            'action' => 'put',
            'filename' => $filename,
            'content' => $this->minifyHtml($content)
        ];
        $jobDispatcher->dispatch(\CrawlersOptimizer\Job\CacheStorageFileSystem::class, $params);

    }

    public function getCache($request)
    {

        $key = $this->prepCacheKey($request);
        $path = $request->getUri()->getPath();
        $this->cacheName = $this->cacheDir.$path.'/'.$key.'.html';
        if(file_exists($this->cacheName)){
            return file_get_contents($this->cacheName);
        }
        return false;

    }

    public function cleanerCache()
    {
        
        $timeout = $this->getSets('crawlersoptimizer_cache_timeout_cleaner');
        $last = $this->getSets('crawlersoptimizer_cache_last_cleaned');
        $current = date('U');
        if($timeout > 0 && $last + $timeout < $current){
            if($last > 0){
                $jobDispatcher = $this->getServiceLocator()->get('Omeka\JobDispatcher');
                $jobDispatcher->dispatch(\CrawlersOptimizer\Job\CacheStorageFileSystem::class, ['action' => 'purge']);
            }
            $this->setSets('crawlersoptimizer_cache_last_cleaned', $current);
        }

    }

    public function purgeCache()
    {
        
        return $this->cleaningCacheDir($this->cacheDir);

    }

    private function cleaningCacheDir($dir, $r = [])
    {

        foreach (glob($dir.'/*') as $file) {
            if(is_dir($file)){
                $r = $this->cleaningCacheDir($file, $r);
                $r[$file] = rmdir($file);
            }else{
                $r[$file] = unlink($file);
            }
        }
        return $r;

    }

    public function minifyHtml(string $html): string {
        // 1. Видаляємо HTML-коментарі (крім conditional comments для IE, якщо вони ще десь є)
        // $html = preg_replace('/<!--(?!\s*\[if[^\]]*\]).*?-->/s', '', $html);

        // 2. Тимчасово захищаємо вміст <pre> та <textarea>, щоб не порушити переноси рядків
        // $placeholders = [];
        // $html = preg_replace_callback('/<(textarea|pre)\b[^>]*>.*?<\/\1>/si', function($matches) use (&$placeholders) {
        //     $placeholder = '___PLACEHOLDER_' . count($placeholders) . '___';
        //     $placeholders[$placeholder] = $matches[0];
        //     return $placeholder;
        // }, $html);

        // 3. Зменшуємо послідовності пробілів, табуляцій та переносів до одного пробілу
        // $html = preg_replace('/\s+/', ' ', $html);

        // 4. Видаляємо пробіли між тегами (опціонально, але сильно стискає)
        // $html = preg_replace('/>\s+</', '><', $html);

        // 5. Повертаємо назад збережені <pre> та <textarea>
        // if (!empty($placeholders)) {
        //     $html = strtr($html, $placeholders);
        // }

        return trim($html);
    }

}
