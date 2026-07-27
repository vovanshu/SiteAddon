<?php declare(strict_types=1);

/**
 */
namespace SiteAddon;

return [
    'permissions' => [
        'classes' => [
            'siteaddon' => 'Site Additions', // @translate
        ],
        'labels' => [
            'update_doctrine' => 'Update Doctrine',  // @translate
            'backups' => 'Backups',  // @translate
        ],
        'rules' => [
            'siteaddon' => [
                'SiteAddon\Controller\Admin\settingsController' => [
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
            'myroutes' => Api\Adapter\MyroutesAdapter::class,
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
            'SiteAddon' => Service\ControllerPlugin\GeneralPluginFactory::class,
        ],
    ],
    'service_manager' => [
        'factories' => [
            'SiteAddon' => Service\ControllerPlugin\GeneralPluginFactory::class,
            // 'CacheStorageFileSystem' => Service\ControllerPlugin\CacheStorageFileSystemFactory::class,
            'CacheManager' => Service\ControllerPlugin\CacheManagerFactory::class,
        ],
    ],
    'controllers' => [
        'factories' => [
            'SiteAddon\Controller\Admin\Settings' => Service\Controller\Admin\SettingsControllerFactory::class,
            'SiteAddon\Controller\Admin\Browses' => Service\Controller\Admin\BrowsesControllerFactory::class,
            'SiteAddon\Controller\Admin\Myroutes' => Service\Controller\Admin\MyroutesControllerFactory::class,
            Controller\Site\BrowseController::class => Service\Controller\Site\BrowseControllerFactory::class,
            Controller\Site\RedirectorController::class => Service\Controller\Site\RedirectorControllerFactory::class,
        ],
    ],
    'form_elements' => [
        'factories' => [
            Form\BrowseForm::class => Service\Form\FormFactory::class,
            Form\MyroutesForm::class => Service\Form\FormFactory::class,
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
    'navigation_links' => [
        'invokables' => [
            'Browses' => Site\Navigation\Link\Browses::class,
        ],
    ],
    'navigation' => [
        'AdminModule' => [
            'site-addon' => [
                'label' => 'Site Additions', // @translate
                'route' => 'admin/site-addon/default',
                'class' => 'fa-passport',
                'resource' => 'SiteAddon\Controller\Admin\Myroutes',
                'controller' => 'myroutes',
                'pages' => [
                    [
                        'label' => 'My Routes', // @translate
                        'route' => 'admin/site-addon/default',
                        'controller' => 'myroutes',
                        'action' => 'browse',
                        'class' => 'o-icon-items',
                        'resource' => 'SiteAddon\Controller\Admin\Myroutes',
                        'pages' => [
                            [
                                'route' => 'admin/site-addon/default',
                                'controller' => 'myroutes',
                                'action' => 'browse',
                                'visible' => false,
                            ],
                            [
                                'route' => 'admin/site-addon/default',
                                'controller' => 'myroutes',
                                'action' => 'add',
                                'visible' => false,
                            ],
                            [
                                'route' => 'admin/site-addon/id',
                                'controller' => 'myroutes',
                                'action' => 'edit',
                                'visible' => false,
                            ],
                            [
                                'route' => 'admin/site-addon/id',
                                'controller' => 'myroutes',
                                'action' => 'delete',
                                'visible' => false,
                            ],
                            [
                                'route' => 'admin/site-addon/id',
                                'controller' => 'myroutes',
                                'action' => 'configure-reader',
                                'visible' => false,
                            ],
                            [
                                'route' => 'admin/site-addon/id',
                                'controller' => 'myroutes',
                                'action' => 'configure-processor',
                                'visible' => false,
                            ],
                        ],
                    ],
                    [
                        'label' => 'Browses', // @translate
                        'route' => 'admin/site-addon/default',
                        'controller' => 'browses',
                        'action' => 'browse',
                        'class' => 'o-icon-items',
                        'resource' => 'SiteAddon\Controller\Admin\Browses',
                        'pages' => [
                            [
                                'route' => 'admin/site-addon/default',
                                'controller' => 'browses',
                                'action' => 'browse',
                                'visible' => false,
                            ],
                            [
                                'route' => 'admin/site-addon/default',
                                'controller' => 'browses',
                                'action' => 'add',
                                'visible' => false,
                            ],
                            [
                                'route' => 'admin/site-addon/id',
                                'controller' => 'browses',
                                'action' => 'edit',
                                'visible' => false,
                            ],
                            [
                                'route' => 'admin/site-addon/id',
                                'controller' => 'browses',
                                'action' => 'delete',
                                'visible' => false,
                            ],
                            [
                                'route' => 'admin/site-addon/id',
                                'controller' => 'browses',
                                'action' => 'configure-reader',
                                'visible' => false,
                            ],
                            [
                                'route' => 'admin/site-addon/id',
                                'controller' => 'browses',
                                'action' => 'configure-processor',
                                'visible' => false,
                            ],
                        ],
                    ],
                    [
                        'label' => 'Schema', // @translate
                        'route' => 'admin/site-addon/default',
                        'controller' => 'schemas',
                        'action' => 'index',
                        'resource' => 'SiteAddon\Controller\Admin\Schemas',
                    ],
                    [
                        'label' => 'Settings', // @translate
                        'route' => 'admin/site-addon/default',
                        'controller' => 'settings',
                        'resource' => 'SiteAddon\Controller\Admin\Settings',
                        'visible' => false,
                        'pages' => [
                            [
                                'route' => 'admin/site-addon/default',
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
                    'site-addon' => [
                        'type' => \Laminas\Router\Http\Literal::class,
                        'options' => [
                            'route' => '/site-addon',
                            'defaults' => [
                                '__NAMESPACE__' => 'SiteAddon\Controller\Admin',
                                '__ADMIN__' => true,
                                // '__CONTROLLER__' => 'SiteAddon',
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
                                        'controller' => 'settings|myroutes|schemas|browses',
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
                                        'controller' => 'settings|myroutes|schemas|browses',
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
                                        'controller' => 'settings|myroutes|schemas|browses',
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
            // 'site' => [
            //     'child_routes' => [
            //         'site-addon-browse' => [
            //             'type' => 'Segment',
            //             'options' => [
            //                 'route' => '/browse[/:action][/:name]',
            //                 'constraints' => [
            //                     'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
            //                     'name' => '[a-zA-Z][a-zA-Z0-9_-]*',
            //                 ],
            //                 'defaults' => [
            //                     '__NAMESPACE__' => 'SiteAddon\Controller\Site',
            //                     '__CONTROLLER__' => 'SiteAddonBrowse',
            //                     'controller' => Controller\Site\BrowseController::class,
            //                     'action' => 'index',
            //                 ],
            //             ],
            //             'may_terminate' => true,
            //         ],
            //     ],
            // ],
        ],
    ],
    // Don't edit these options here: copy this key in your own omeka config/local.config.php
    // and modify options as you want.
    'SiteAddon' => [
        'debug' => False,
        'backups' => OMEKA_PATH.'/files/backup/SiteAddon/',
        'cache_dir' => OMEKA_PATH.'/cache',
        'settings' => [
            'siteaddon_in_global_settings' => 'false',
            'siteaddon_in_site_settings' => 'false',
            'siteaddon_browse_enable' => 'false',
            'siteaddon_cache_enable' => 'false',
            'siteaddon_cache_ttl' => 3600,
            'siteaddon_cache_queries_ttl' => 3600,
            'siteaddon_cache_life_time' => 3600,
            'siteaddon_cache_driver' => 'disabled',
            'siteaddon_cache_namespace' => '',
            'siteaddon_cache_queries_driver' => 'disabled',
            'siteaddon_cache_queries_namespace' => '',
            'siteaddon_cache_timeout_cleaner' => 0,
            'siteaddon_cache_last_cleaned' => 0,
            'siteaddon_cache_excluded' => '/admin
/files
/api
/iiif
/oai
/login
/logout
/forgot-password',
            'siteaddon_schema_enable' => 'false',
            // 'siteaddon_sitemap_enable' => 'false',
            // 'siteaddon_domainsite_enable' => 'false',
            'siteaddon_browse_template_path' => 'browses',
            'siteaddon_browse_template_path_mobile' => 'browses',
            'siteaddon_browse_template_path_bot' => 'browses/bots',
            'siteaddon_skiplink_pageby' => 'ABCDEFGHIJKLMNOPQRSTUVWXYZАБВГҐДЕЄЖЗИІЇЙКЛМНОПРСТУФХЦЧШЩЬЮЯ',
            
        ],
        'route_types' => [
            'browses' => 'Route for Browses', // @translate
            'redirectbyprop' => 'Route for redirect by property', // @translate
            'redirecturl' => 'Route for redirect by URL', // @translate
        ],
        'browse_types' => [
            'default' => 'General Items list with metadata', // @translate
            'values' => 'List of values', // @translate
            'values2' => 'List of values V2', // @translate
        ],
        'browser_default_sort_order' => 'asc',
        'browser_sort_orders' => [
            'asc' => 'Ascending', // @translate
            'desc' => 'Descending', // @translate
        ],
        'cache_drive' => [
            'disabled' => 'Disabled', // @translate
            'files' => 'Local files', // @translate
            'redis' => 'Redis server', // @translate
            'memcached' => 'Memcached server', // @translate
            'apcu' => 'APC User Cache for PHP', // @translate
        ]
    ],
];
