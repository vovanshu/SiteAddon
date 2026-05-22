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
    // 'api_adapters' => [
    //     'invokables' => [
    //         'roles' => Api\Adapter\RoleAdapter::class,
    //     ],
    // ],
    // 'entity_manager' => [
    //     'mapping_classes_paths' => [
    //         dirname(__DIR__) . '/src/Entity',
    //     ],
    //     'proxy_paths' => [
    //         dirname(__DIR__) . '/data/doctrine-proxies',
    //     ],
    // ],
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
            Controller\Admin\SettingsController::class => Service\Controller\Admin\SettingsControllerFactory::class,
            Controller\Site\BrowseController::class => Service\Controller\Site\BrowseControllerFactory::class,
        ],
    ],
    'form_elements' => [
        'factories' => [
            // Form\RoleEditForm::class => Service\Form\RoleEditFormFactory::class,
        ],
    ],
    // 'navigation' => [
    //     'AdminGlobal' => [
    //         [
    //             'label' => 'Roles Manager', // @translate
    //             'class' => 'o-icon-users',
    //             'route' => 'admin/roles',
    //             'resource' => Controller\Admin\RoleController::class,
    //             'controller' => 'roles',
    //             'privilege' => 'browse',
    //         ],
    //     ],
    // ],
    'router' => [
        'routes' => [
            'admin' => [
                'child_routes' => [
                    'crawlers-optimizer-settings' => [
                        'type' => \Laminas\Router\Http\Segment::class,
                        'options' => [
                            'route' => '/crawlers-optimizer-settings[/:action][/:name]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                                'name' => '[.a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                '__NAMESPACE__' => 'CrawlersOptimizer\Controller\Admin',
                                '__CONTROLLER__' => 'settings',
                                'controller' => Controller\Admin\SettingsController::class,
                                'action' => 'edit',
                            ],
                        ],
                    ],
                    // 'roles' => [
                    //     'type' => \Laminas\Router\Http\Segment::class,
                    //     'options' => [
                    //         'route' => '/roles[/:action][/:id]',
                    //         'constraints' => [
                    //             'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                    //             'id' => '\d+',
                    //         ],
                    //         'defaults' => [
                    //             '__NAMESPACE__' => 'RolesManager\Controller\Admin',
                    //             '__CONTROLLER__' => 'roles',
                    //             'controller' => Controller\Admin\RoleController::class,
                    //             'action' => 'browse',
                    //         ],
                    //     ],
                    // ],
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
    // Don't edit these options here: copy this key in your own omeka config/local.config.php
    // and modify options as you want.
    'CrawlersOptimizer' => [
        'debug' => False,
        'backups' => OMEKA_PATH.'/files/backup/CrawlersOptimizer/',
        'settings' => [
            'crawlersoptimizer_enable' => 'false',
        ],
    ],
];
