<?php
namespace SiteAddon\Service\Controller\Admin;

use SiteAddon\Controller\Admin\BrowsesController;
use Laminas\ServiceManager\Factory\FactoryInterface;

class BrowsesControllerFactory implements FactoryInterface
{
    public function __invoke($serviceLocator, $requestedName, ?array $options = null)
    {
        return new BrowsesController($serviceLocator, $requestedName, $options);
    }
}
