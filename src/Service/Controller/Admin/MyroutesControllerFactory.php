<?php
namespace SiteAddon\Service\Controller\Admin;

use SiteAddon\Controller\Admin\MyroutesController;
use Laminas\ServiceManager\Factory\FactoryInterface;

class MyroutesControllerFactory implements FactoryInterface
{
    public function __invoke($serviceLocator, $requestedName, ?array $options = null)
    {
        return new MyroutesController($serviceLocator, $requestedName, $options);
    }
}
