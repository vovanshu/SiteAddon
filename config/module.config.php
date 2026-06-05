<?php declare(strict_types=1);

/**
 */
namespace CrawlersOptimizer;

return [
    'permissions' => [
        'classes' => [
            'crawlersoptimizer' => 'Crawlers Optimizer', // @translate
        ],
        'labels' => [
            'update_doctrine' => 'Update Doctrine',  // @translate
            'backups' => 'Backups',  // @translate
        ],
        'rules' => [
            'crawlersoptimizer' => [
                'CrawlersOptimizer\Controller\Admin\settingsController' => [
                    'settings' => [
                        'edit',
                    ],
                    'update_doctrine' => [
                        'updoctrine',
                    ],
                    'backups' => [
                        'backups', 'backuping', 'details', 'delete', 'delete-confirm', 'restore', 'restore-confirm',
                    ],
                ],
            ],
        ],
    ],
    'api_adapters' => [
        'invokables' => [
            'browses' => Api\Adapter\BrowsesAdapter::class,
        ],
    ],
    'entity_manager' => [
        'mapping_classes_paths' => [
            dirname(__DIR__) . '/src/Entity',
        ],
        'proxy_paths' => [
            dirname(__DIR__) . '/data/doctrine-proxies',
        ],
    ],
    'view_manager' => [
        'template_path_stack' => [
            dirname(__DIR__) . '/view',
        ],
        'strategies' => [
            'ViewJsonStrategy',
        ],
    ],
    'view_helpers' => [
        // 'invokables' => [
        //     'itemSetSelector' => View\Helper\ItemSetSelector::class,
        //     'siteSelector' => View\Helper\SiteSelector::class,
        // ],
        'factories' => [
            'CrawlersOptimizer' => Service\ControllerPlugin\GeneralPluginFactory::class,
        ],
    ],
    'service_manager' => [
        'factories' => [
            'CrawlersOptimizer' => Service\ControllerPlugin\GeneralPluginFactory::class,
        ],
    ],
    'controllers' => [
        'factories' => [
            'CrawlersOptimizer\Controller\Admin\Settings' => Service\Controller\Admin\SettingsControllerFactory::class,
            'CrawlersOptimizer\Controller\Admin\Browses' => Service\Controller\Admin\BrowsesFactory::class,
            Controller\Site\BrowseController::class => Service\Controller\Site\BrowseControllerFactory::class,
        ],
    ],
    'form_elements' => [
        'factories' => [
            Form\BrowseForm::class => Service\Form\FormFactory::class,
        ],
    ],
    'translator' => [
        'translation_file_patterns' => [
            [
                'type' => 'gettext',
                'base_dir' => dirname(__DIR__) . '/language',
                'pattern' => '%s.mo',
                'text_domain' => null,
            ],
        ],
    ],
    'navigation' => [
        'AdminGlobal' => [
            'crawlers-optimizer' => [
                'label' => 'Crawlers Optimizer', // @translate
                'route' => 'admin/crawlers-optimizer/default',
                'controller' => 'browses',
                'class' => 'o-icon- fa-cloud-upload-alt',
                'pages' => [
                    [
                        'label' => 'Browses', // @translate
                        'route' => 'admin/crawlers-optimizer/default',
                        'controller' => 'browses',
                        'action' => 'browse',
                        'resource' => 'CrawlersOptimizer\Controller\Admin\Browses',
                        'pages' => [
                            [
                                'route' => 'admin/crawlers-optimizer/default',
                                'controller' => 'browses',
                                'action' => 'browse',
                                'visible' => false,
                            ],
                            [
                                'route' => 'admin/crawlers-optimizer/default',
                                'controller' => 'browses',
                                'action' => 'add',
                                'visible' => false,
                            ],
                            [
                                'route' => 'admin/crawlers-optimizer/id',
                                'controller' => 'browses',
                                'action' => 'edit',
                                'visible' => false,
                            ],
                            [
                                'route' => 'admin/crawlers-optimizer/id',
                                'controller' => 'browses',
                                'action' => 'delete',
                                'visible' => false,
                            ],
                            [
                                'route' => 'admin/crawlers-optimizer/id',
                                'controller' => 'browses',
                                'action' => 'configure-reader',
                                'visible' => false,
                            ],
                            [
                                'route' => 'admin/crawlers-optimizer/id',
                                'controller' => 'browses',
                                'action' => 'configure-processor',
                                'visible' => false,
                            ],
                        ],
                    ],
                    [
                        'label' => 'Schema', // @translate
                        'route' => 'admin/crawlers-optimizer/default',
                        'controller' => 'schemas',
                        'action' => 'index',
                        'resource' => 'CrawlersOptimizer\Controller\Admin\Schemas',
                    ],
                    [
                        'label' => 'Settings', // @translate
                        'route' => 'admin/crawlers-optimizer/default',
                        'controller' => 'settings',
                        'resource' => 'CrawlersOptimizer\Controller\Admin\Settings',
                        'visible' => false,
                        'pages' => [
                            [
                                'route' => 'admin/crawlers-optimizer/default',
                                'controller' => 'settings',
                                'visible' => false,
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],
    'router' => [
        'routes' => [
            'admin' => [
                'child_routes' => [
                    'crawlers-optimizer' => [
                        'type' => \Laminas\Router\Http\Literal::class,
                        'options' => [
                            'route' => '/crawlers-optimizer',
                            'defaults' => [
                                '__NAMESPACE__' => 'CrawlersOptimizer\Controller\Admin',
                                '__ADMIN__' => true,
                                // '__CONTROLLER__' => 'CrawlersOptimizer',
                                'controller' => 'browses',
                                // 'action' => 'browse',
                            ],
                        ],
                        'may_terminate' => true,
                        'child_routes' => [
                            'default' => [
                                'type' => \Laminas\Router\Http\Segment::class,
                                'options' => [
                                    'route' => '/:controller[/:action]',
                                    'constraints' => [
                                        'controller' => 'settings|schemas|browses',
                                        'action' => '[a-zA-Z][a-zA-Z0-9_-]*'
                                    ],
                                    // 'defaults' => [
                                    //     'action' => 'browse',
                                    // ],
                                ],
                            ],
                            'id' => [
                                'type' => \Laminas\Router\Http\Segment::class,
                                'options' => [
                                    'route' => '/:controller/:id[/:action]',
                                    'constraints' => [
                                        'controller' => 'settings|schemas|browses',
                                        'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                                        'id' => '\d+',
                                    ],
                                    'defaults' => [
                                        'action' => 'browse',
                                    ],
                                ],
                            ],
                            'name' => [
                                'type' => \Laminas\Router\Http\Segment::class,
                                'options' => [
                                    'route' => '/:controller/:action/:name',
                                    'constraints' => [
                                        'controller' => 'settings|schemas|browses',
                                        'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                                        'name' => '[.a-zA-Z0-9_-]*',
                                    ],
                                    'defaults' => [
                                        'action' => 'browse',
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'site' => [
                'child_routes' => [
                    'crawlers-optimizer-browse' => [
                        'type' => 'Segment',
                        'options' => [
                            'route' => '/browse[/:action][/:name]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                                'name' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                '__NAMESPACE__' => 'CrawlersOptimizer\Controller\Site',
                                '__CONTROLLER__' => 'CrawlersOptimizer',
                                'controller' => Controller\Site\BrowseController::class,
                                'action' => 'index',
                            ],
                        ],
                        'may_terminate' => true,
                    ],
                ],
            ],
        ],
    ],
    // Don't edit these options here: copy this key in your own omeka config/local.config.php
    // and modify options as you want.
    'CrawlersOptimizer' => [
        'debug' => False,
        'backups' => OMEKA_PATH.'/files/backup/CrawlersOptimizer/',
        'settings' => [
            'crawlersoptimizer_enable' => 'false',
            'crawlersoptimizer_template_path' => 'crawlers',
        ],
        'browse_types' => [
            'default' => 'General Items list with metadata', // @translate
            'values' => 'List of values', // @translate
        ],
        'browser_default_sort_order' => 'asc',
        'browser_sort_orders' => [
            'asc' => 'Ascending', // @translate
            'desc' => 'Descending', // @translate
        ]
    ],
];
