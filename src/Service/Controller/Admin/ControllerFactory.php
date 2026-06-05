<?php
namespace CrawlersOptimizer\Service\Controller\Admin;

use Laminas\ServiceManager\Factory\FactoryInterface;

class BrowseFactory implements FactoryInterface
{
    public function __invoke($serviceLocator, $requestedName, ?array $options = null)
    {
        return new $requestedName($serviceLocator);
    }
}
