<?php declare(strict_types=1);

namespace CrawlersOptimizer\Service\ControllerPlugin;

use CrawlersOptimizer\Mvc\Controller\Plugin\CacheStorageFileSystem;
use Interop\Container\ContainerInterface;
use Laminas\ServiceManager\Factory\FactoryInterface;

class CacheStorageFileSystemFactory implements FactoryInterface
{

    public function __invoke(ContainerInterface $serviceLocator, $requestedName, ?array $options = null)
    {
        return new CacheStorageFileSystem($serviceLocator, $requestedName, $options);
    }
}
