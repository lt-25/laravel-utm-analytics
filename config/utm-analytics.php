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
    |
    | Set to 0 to disable query caching.
    |
    */
    'cache_ttl' => env('UTM_ANALYTICS_CACHE_TTL', 60),

    /*
    |--------------------------------------------------------------------------
    | Live Stats Auto-Refresh Interval
    |--------------------------------------------------------------------------
    |
    | Polling interval for the TrafficStatsWidget ("Active Now"). Set to null
    | to disable auto-refresh.
    |
    */
    'polling_interval' => env('UTM_ANALYTICS_POLLING_INTERVAL', '30s'),

    /*
    |--------------------------------------------------------------------------
    | Custom Query Parameters to Track
    |--------------------------------------------------------------------------
    |
    | Extra URL query parameters (besides utm_*) to capture into
    | sessions.custom_params. Use ['*'] to capture all non-sensitive params.
    |
    */
    'tracked_query_params' => ['ref', 'gclid', 'fbclid'],

    /*
    |--------------------------------------------------------------------------
    | Acquisition Channel Rules
    |--------------------------------------------------------------------------
    |
    | Used by the "Channels" breakdown. A visit is classified in this order:
    | paid -> email -> social -> organic search -> referral -> campaign -> direct.
    | Domains support a trailing wildcard, e.g. "google.*" matches google.co.in.
    | All values are compared case-insensitively.
    |
    */
    'channels' => [
        'paid_mediums' => ['cpc', 'ppc', 'paid', 'paidsearch', 'paid_search', 'paid_social', 'paidsocial', 'display', 'banner', 'retargeting'],
        'email_mediums' => ['email', 'e-mail', 'newsletter', 'mail'],
        'social_mediums' => [
            'social', 'social_media', 'social-media', 'social_network', 'social-network', 'sm',
            'whatsapp', 'telegram', 'facebook', 'instagram', 'linkedin', 'twitter', 'youtube', 'tiktok',
        ],
        'organic_mediums' => ['organic'],
        'social_domains' => [
            'facebook.com', 'm.facebook.com', 'l.facebook.com', 'instagram.com', 'l.instagram.com',
            't.co', 'twitter.com', 'x.com', 'linkedin.com', 'lnkd.in', 'youtube.com', 'youtu.be',
            'reddit.com', 'pinterest.com', 'tiktok.com', 'threads.net', 'whatsapp.com', 'wa.me',
        ],
        'search_domains' => [
            'google.*', 'bing.com', 'duckduckgo.com', 'yahoo.*', 'baidu.com', 'yandex.*', 'ecosia.org', 'search.brave.com',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | CSV Export (Filament Dashboard)
    |--------------------------------------------------------------------------
    |
    | 'ability' is an optional Gate ability (e.g. Filament Shield's
    | "export_utm_analytics"). When null, anyone who can open the dashboard
    | can export it.
    |
    */
    'export' => [
        'enabled' => env('UTM_ANALYTICS_EXPORT_ENABLED', true),
        'ability' => env('UTM_ANALYTICS_EXPORT_ABILITY', null),
    ],

];
