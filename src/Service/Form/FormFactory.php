<?php
namespace CrawlersOptimizer\Service\Form;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
// use CrawlersOptimizer\Form\BrowseForm;

class FormFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $services, $requestedName, ?array $options = null)
    {
        $class = new $requestedName();
        $class->setServiceLocator($services);
        return $class;
    }
}
