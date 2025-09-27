<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Laravel Duplicator Configuration
    |--------------------------------------------------------------------------
    */

    'enabled' => env('DUPLICATOR_ENABLED', true),

    'route_prefix' => 'duplicator',

    'middleware' => ['web'],

    // Directories and files to exclude from packaging
    'exclude' => [
        'node_modules',
        'vendor',
        'storage/logs',
        'storage/framework/cache',
        'storage/framework/sessions',
        'storage/framework/views',
        '.git',
        '.env',
        '.env.example',
        'tests',
        '.phpunit.result.cache',
        'phpunit.xml',
    ],

    // Files that should be included even if in exclude patterns
    'force_include' => [
        '.env.example',
    ],

    // Package output settings
    'output' => [
        'directory' => storage_path('app/duplicator'),
        'filename_pattern' => '{app_name}_{timestamp}.zip',
    ],

    // Database settings
    'database' => [
        'include_data' => true,
        'exclude_tables' => [
            'sessions',
            'cache',
            'jobs',
            'failed_jobs',
        ],
    ],

    // Installer settings
    'installer' => [
        'create_installer' => true,
        'installer_name' => 'install.php',
        'require_database_setup' => true,
    ],
];