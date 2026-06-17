<?php
namespace SiteAddon\Service\Controller\Admin;

use Laminas\ServiceManager\Factory\FactoryInterface;
use SiteAddon\Controller\Admin\SettingsController;

class SettingsControllerFactory implements FactoryInterface
{

    public function __invoke($services, $requestedName, ?array $options = null)
    {
        return new SettingsController($services, $requestedName, $options);
    }
}
