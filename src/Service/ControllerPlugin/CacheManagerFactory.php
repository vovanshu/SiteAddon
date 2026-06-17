<?php declare(strict_types=1);

namespace SiteAddon\Service\ControllerPlugin;

use SiteAddon\Mvc\Controller\Plugin\CacheManager;
use Interop\Container\ContainerInterface;
use Laminas\ServiceManager\Factory\FactoryInterface;

class CacheManagerFactory implements FactoryInterface
{

    public function __invoke(ContainerInterface $serviceLocator, $requestedName, ?array $options = null)
    {
        return new CacheManager($serviceLocator, $requestedName, $options);
    }
}
