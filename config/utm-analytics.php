<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Enable Analytics Tracking
    |--------------------------------------------------------------------------
    */
    'enabled' => env('UTM_ANALYTICS_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Database Table Prefix
    |--------------------------------------------------------------------------
    */
    'table_prefix' => env('UTM_ANALYTICS_TABLE_PREFIX', 'utm_analytics_'),

    /*
    |--------------------------------------------------------------------------
    | Queue Configuration
    |--------------------------------------------------------------------------
    |
    | Dispatching hits to a queue keeps page response times unaffected.
    | Set 'enabled' to false to record hits synchronously.
    |
    */
    'queue' => [
        'enabled' => env('UTM_ANALYTICS_QUEUE_ENABLED', true),
        'connection' => env('UTM_ANALYTICS_QUEUE_CONNECTION', null),
        'name' => env('UTM_ANALYTICS_QUEUE_NAME', 'default'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Automatically Attach Middleware to "web" Group
    |--------------------------------------------------------------------------
    */
    'auto_register_middleware' => true,

    /*
    |--------------------------------------------------------------------------
    | Session Configuration
    |--------------------------------------------------------------------------
    */
    'session_timeout_minutes' => 30,
    'cookie_name' => 'utm_analytics_sid',

    /*
    |--------------------------------------------------------------------------
    | Excluded Paths (Wildcard patterns supported)
    |--------------------------------------------------------------------------
    */
    'excluded_paths' => [
        'admin',
        'admin/*',
        'filament/*',
        'livewire/*',
        'horizon',
        'horizon/*',
        'telescope',
        'telescope/*',
        'up',
        'utm-analytics/*',
        '_debugbar/*',
        'sanctum/*',
        'api/*',
    ],

    /*
    |--------------------------------------------------------------------------
    | Ignore Bots & Crawlers
    |--------------------------------------------------------------------------
    */
    'ignore_bots' => true,

    /*
    |--------------------------------------------------------------------------
    | Beacon Endpoint Route Prefix
    |--------------------------------------------------------------------------
    */
    'beacon_path' => 'utm-analytics/collect',

    /*
    |--------------------------------------------------------------------------
    | Data Retention (Days)
    |--------------------------------------------------------------------------
    |
    | Used by `php artisan utm-analytics:prune`. Set to null to keep forever.
    |
    */
    'retention_days' => env('UTM_ANALYTICS_RETENTION_DAYS', 365),

    /*
    |--------------------------------------------------------------------------
    | Dashboard Cache TTL (Seconds)
    |--------------------------------------------------------------------------
    */
    'cache_ttl' => env('UTM_ANALYTICS_CACHE_TTL', 60),

];
