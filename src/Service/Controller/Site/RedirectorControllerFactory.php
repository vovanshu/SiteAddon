<?php
namespace SiteAddon\Service\Controller\Site;

use SiteAddon\Controller\Site\RedirectorController;
use Laminas\ServiceManager\Factory\FactoryInterface;

class RedirectorControllerFactory implements FactoryInterface
{
    public function __invoke($serviceLocator, $requestedName, ?array $options = null)
    {
        $class = new RedirectorController();
        $class->setServiceLocator($serviceLocator);
        return $class;
    }
}
