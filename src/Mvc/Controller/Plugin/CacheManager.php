<?php

namespace SiteAddon\Mvc\Controller\Plugin;

use Symfony\Component\Cache\Adapter\RedisAdapter;
use Symfony\Component\Cache\Adapter\MemcachedAdapter;
use Symfony\Component\Cache\Adapter\ApcuAdapter;
use Symfony\Component\Cache\Adapter\PhpFilesAdapter;
use Symfony\Component\Cache\Adapter\TagAwareAdapter;
use Symfony\Component\Cache\Adapter\FilesystemTagAwareAdapter;
use Symfony\Component\Cache\Adapter\RedisTagAwareAdapter;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;
use SiteAddon\TraitGeneral;

class CacheManager
{

    use TraitGeneral;

    // private TagAwareCacheInterface $cache;
    private $cache;

    protected $cacheKey;

    protected $cacheDir;

    public function __construct($serviceLocator, $requestedName = Null, ?array $options = null)
    {
        $this->setServiceLocator($serviceLocator);
        $this->cacheDir = $this->getConf('cache_dir');
    }

    public function __invoke()
    {
        return $this;
    }

    /**
     * 
     * @param string $driver 'files' або 'redis'
     * @param string $namespace Example, 'redis://127.0.0.1:6379', 'app_cache'
     * @param int $defaultLifetime
     * @param string $cachespace
     */
    public function storage_init(string $driver = 'files', string $namespace = 'app_cache', $defaultLifetime = 3600, string $cachespace = 'default')
    {

        if(!empty($this->cache[$cachespace])){
            return $this->cache[$cachespace];
        }
        if ($driver === 'redis' && !empty($namespace)) {
            $client = RedisAdapter::createConnection($namespace);
            $this->cache[$cachespace] = new RedisTagAwareAdapter($client);
        }elseif ($driver === 'memcached' && !empty($namespace)) {
            $client = MemcachedAdapter::createConnection($namespace);
            $itemsPool = new MemcachedAdapter($client, 'items', $defaultLifetime);
            $tagsPool = new MemcachedAdapter($client, 'tags', $defaultLifetime);
            $this->cache[$cachespace] = new TagAwareAdapter($itemsPool, $tagsPool);
        }elseif ($driver === 'apcu') {
            $itemsPool = new ApcuAdapter('items', $defaultLifetime);
            $tagsPool = new ApcuAdapter('tags', $defaultLifetime);
            $this->cache[$cachespace] = new TagAwareAdapter($itemsPool, $tagsPool);
        } else {
            if(!file_exists($this->cacheDir)){
                mkdir($this->cacheDir, 0755, true);
            }
            if(!file_exists($this->cacheDir.'/.htaccess')){
                file_put_contents($this->cacheDir.'/.htaccess', "
<IfModule mod_authz_core.c>
    Require all denied
</IfModule>
<IfModule !mod_authz_core.c>
    Order Allow,Deny
    Deny from all
</IfModule>
");
            }
            $this->cache[$cachespace] = new FilesystemTagAwareAdapter(
                $namespace,
                $defaultLifetime,
                $this->cacheDir // Path to cache dir
            );
        }
    }

    public function getCacheSpaces()
    {
    
        if(!empty($this->cache)){
            return array_keys($this->cache);
        }
        return Null;

    }

    /**
     * 
     * @param \Laminas\Http\Request $request
     */
    public function prepCacheKey($request)
    {

        if(!empty($request) && $request instanceof \Laminas\Http\Request){            
            $cacheKey = $request->getUri().'|';
            $cacheKey .= var_export($request->getPost(), True).'|';
            $cacheKey .= var_export($request->getQuery(), True).'|';
            $UA = $this->getUserAgent();
            if($UA->isBot()){
                $cacheKey .= 'isBot';
            }elseif($UA->isMobile()){
                $cacheKey .= 'isMobile';
            }else{
                $cacheKey .= 'isDefault';
            }
            $this->cacheKey = md5($cacheKey);
        }
        return $this->cacheKey;

    }

    public function getCacheKey()
    {
        return $this->cacheKey;
    }

    /**
     * Get cache
     */
    public function get(string $key, string $cachespace = 'default'): mixed
    {
        $item = $this->cache[$cachespace]->getItem($key);
        return $item->isHit() ? $item->get() : null;
    }

    /**
     * Set cache
     * 
     * @param string $key
     * @param mixed $value
     * @param int $ttl
     * @param array $tags
     */
    public function set(string $key, mixed $value, int $ttl = 3600, array $tags = [], string $cachespace = 'default'): bool
    {
        $item = $this->cache[$cachespace]->getItem($key);
        $item->set($value);
        $item->expiresAfter($ttl);

        if (!empty($tags)) {
            $item->tag($tags);
        }

        return $this->cache[$cachespace]->save($item);
    }

    /**
     * 
     * @param string $key
     * @param callable $callback function for create html if cache no exists
     * @param int $ttl time life
     * @param array $tags
     */
    public function remember(string $key, callable $callback, int $ttl = 3600, array $tags = [], string $cachespace = 'default'): mixed
    {
        return $this->cache[$cachespace]->get($key, function (ItemInterface $item) use ($callback, $ttl, $tags) {
            $item->expiresAfter($ttl);
            
            if (!empty($tags)) {
                $item->tag($tags);
            }
            
            return $callback();
        });
    }

    /**
     * Delete cache by key
     */
    public function delete(string $key, string $cachespace = 'default'): bool
    {
        return $this->cache[$cachespace]->deleteItem($key);
    }

    /**
     * Clear cache by tags
     * 
     * @param array $tags
     */
    public function invalidateTags(array $tags, string $cachespace = 'default'): bool
    {
        return $this->cache[$cachespace]->invalidateTags($tags);
    }

    /**
     * Clear cache
     */
    public function clear(string $cachespace = 'default'): bool
    {
        return $this->cache[$cachespace]->clear();
    }

    public function cleanerCache()
    {
        
        $timeout = $this->getSets('siteaddon_cache_timeout_cleaner');
        $last = $this->getSets('siteaddon_cache_last_cleaned');
        $current = date('U');
        if($timeout > 0 && $last + $timeout < $current){
            if($last > 0){
                $jobDispatcher = $this->getServiceLocator()->get('Omeka\JobDispatcher');
                $jobDispatcher->dispatch(\SiteAddon\Job\CacheManager::class, ['action' => 'clear']);
            }
            $this->setSets('siteaddon_cache_last_cleaned', $current);
        }

    }
}
