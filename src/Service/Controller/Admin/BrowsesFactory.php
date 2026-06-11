<?php
namespace CrawlersOptimizer\Service\Controller\Admin;

use CrawlersOptimizer\Controller\Admin\Browses;
use Laminas\ServiceManager\Factory\FactoryInterface;

class BrowsesFactory implements FactoryInterface
{
    public function __invoke($serviceLocator, $requestedName, ?array $options = null)
    {
        return new Browses($serviceLocator, $requestedName, $options);
    }
}
