<div align="center">

# Laravel UTM Analytics

**Privacy-friendly, self-hosted UTM & lightweight web analytics for Laravel — with an optional Filament 4/5 Dashboard Plugin.**

[![Latest Version on Packagist](https://img.shields.io/packagist/v/lt-25/laravel-utm-analytics.svg?style=flat-square)](https://packagist.org/packages/lt-25/laravel-utm-analytics)
[![Total Downloads](https://img.shields.io/packagist/dt/lt-25/laravel-utm-analytics.svg?style=flat-square)](https://packagist.org/packages/lt-25/laravel-utm-analytics)
[![Tests](https://img.shields.io/github/actions/workflow/status/lt-25/laravel-utm-analytics/tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/lt-25/laravel-utm-analytics/actions)
[![PHP Version](https://img.shields.io/packagist/php-v/lt-25/laravel-utm-analytics.svg?style=flat-square)](https://packagist.org/packages/lt-25/laravel-utm-analytics)
[![License](https://img.shields.io/packagist/l/lt-25/laravel-utm-analytics.svg?style=flat-square)](LICENSE)

*Track marketing campaigns (`utm_source`, `utm_medium`, `utm_campaign`), referrers, pages, devices, countries, and custom conversion goals directly inside your Laravel app — no GA4 bloat, no third-party cookies, zero latency impact.*

</div>

---

## Why Laravel UTM Analytics?

- **Works Everywhere:** Built for **Laravel 11, 12, and 13**. Use it in standard Laravel apps (Blade, Inertia, Livewire, APIs) OR plug in the built-in **Filament 4 / 5** analytics dashboard.
- **Zero-Latency Tracking:** Hits are dispatched asynchronously via Laravel Queues (Horizon / Redis ready) with an optional synchronous mode.
- **Privacy-Friendly by Design:** Counts unique visitors using a daily rotating SHA-256 hash (`IP + User-Agent + Date + APP_KEY`) — no raw IP addresses stored.
- **Built-in Bot Filtering:** Automatically ignores search crawlers, headless browsers, and uptime monitors.
- **First-Touch UTM Attribution:** Persists UTM parameters across the visitor's session so downstream conversion events stay attributed to the campaign that brought them in.

---

## Features

| Category | Included |
| :--- | :--- |
| **Core KPIs** | Unique Visitors, Page Views, Sessions, Bounce Rate, Avg. Session Duration (with period-over-period % change) |
| **UTM Tracking** | `utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, `utm_content` + searchable breakdown with Visitors % |
| **Content & Acquisition** | Pages, Entry, Exit, Hostname, Referrers, and **Acquisition Channels** (Paid, Email, Social, Organic Search, Referral, Campaign, Direct) |
| **Events & Goals** | Custom server-side conversion events (`UtmAnalytics::trackEvent()`) + optional JS beacon for Outbound Link Clicks & accurate duration |
| **Tech & Geo** | OS, Browsers, Platforms (device type), **Screen resolutions**, Countries, **Languages**, and a Weekday x Hour Heatmap |
| **Filament 4 / 5 Dashboard** | Widget-based dashboard with date-range filters, line/bar traffic chart, expandable UTM breakdown with search, and **CSV export** |
| **Maintenance** | Built-in `utm-analytics:prune` Artisan command for scheduled data retention |

---

## Requirements

- PHP `^8.3` or `^8.4`
- Laravel `^11.0`, `^12.0`, or `^13.0`
- *(Optional)* Filament `^4.0` or `^5.0` for the built-in admin dashboard plugin

---

## Installation

Install the package via Composer:

```bash
composer require lt-25/laravel-utm-analytics
```

Publish the configuration and migration files, then run migrations:

```bash
php artisan vendor:publish --tag="utm-analytics-config"
php artisan vendor:publish --tag="utm-analytics-migrations"
php artisan migrate
```

That's it! The `TrackUtmVisit` middleware is automatically registered on the `web` middleware group and starts capturing visits immediately (while skipping admin panels, Livewire requests, API routes, and bots).

---

## Filament 4 / 5 Dashboard Setup

The dashboard is built from Filament widgets and works with **Filament 4 and 5**.

If your application uses Filament, register `UtmAnalyticsPlugin` in your panel provider (e.g. `app/Providers/Filament/AdminPanelProvider.php`):

```php
use Filament\Panel;
use Lt25\UtmAnalytics\Filament\UtmAnalyticsPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        // ...
        ->plugins([
            UtmAnalyticsPlugin::make()
                ->navigationGroup('Analytics')
                ->navigationLabel('UTM Analytics')
                ->navigationIcon('heroicon-o-chart-bar')
                ->navigationSort(10),
        ]);
}
```

> **Zero-Config Styling:** The dashboard ships with self-contained light & dark mode CSS — no custom Filament theme or Tailwind `@source` setup required.
>
### What's on the dashboard

| Card | Sub-menus |
| :--- | :--- |
| Traffic stats & trend | KPI cards with period comparison; **Line / Bar** toggle on the trend chart |
| UTM attribution | Sources, Mediums, Campaigns, with an **Expand** modal and search |
| Events & conversion goals | Custom events and outbound link clicks |
| Pages | Pages, Entry, Exit, Hostname |
| Acquisition | Referrers, Channels |
| Technology | OS, Browsers, Platforms, Screens |
| Geography & language | Countries, Languages |
| Weekdays x hour | Heatmap of unique visitors by weekday and hour |

Use the **Export CSV** header action to download any dataset (overview, UTM values, pages, channels, tech, heatmap, and more) for the selected date range. Exports are UTF-8 with a BOM so they open cleanly in Excel, and text cells starting with `=`, `+`, `-` or `@` are escaped to prevent spreadsheet formula injection.

> **Screens** and **Languages** come from the browser. Languages come from the `Accept-Language` header on every visit. Screen sizes are sent by the optional beacon (`<x-utm-analytics::beacon-script />`), so include it to get screen data.

> **Filament Shield Compatible:** Run `php artisan shield:generate` to automatically generate permissions for `UtmAnalyticsDashboard`. To restrict CSV export to specific roles, set `UTM_ANALYTICS_EXPORT_ABILITY` (for example `export_utm_analytics`) or the `export.ability` config value.

---

## Standard Laravel Usage (Without Filament)

You don't need Filament to use this package. Query all analytics metrics or track custom conversion events from anywhere using the `UtmAnalytics` facade:

```php
use Lt25\UtmAnalytics\Facades\UtmAnalytics;

// 1. Track custom conversion goals (automatically linked to the visitor's UTM session)
UtmAnalytics::trackEvent('job_applied', [
    'job_id' => $job->id,
    'category' => 'engineering',
]);

// 2. Query analytics data for your own Blade / Inertia / API dashboard
$overview   = UtmAnalytics::getOverview('past_7_days');
$timeSeries = UtmAnalytics::getTimeSeries('past_7_days');
$utmSources = UtmAnalytics::getUtmBreakdown('past_30_days', 'utm_source');
$campaigns  = UtmAnalytics::getUtmBreakdown('past_30_days', 'utm_campaign', search: 'launch');
$topPages   = UtmAnalytics::getPages('past_7_days', 'pages');  // also: 'entry', 'exit', 'hostname'
$referrers  = UtmAnalytics::getReferrers('past_7_days');
$channels   = UtmAnalytics::getChannels('past_30_days');
$events     = UtmAnalytics::getEvents('past_7_days');
$osStats    = UtmAnalytics::getTechBreakdown('past_7_days', 'os');  // also: 'browser', 'device', 'screen_resolution', 'country', 'language'
$heatmap    = UtmAnalytics::getWeekdayHeatmap('past_30_days');
```

### Supported Date Range Presets

`past_hour`, `today`, `yesterday`, `month_to_date`, `last_month`, `past_7_days`, `past_14_days`, `past_30_days`, `past_quarter`, `past_half_year`, `past_year`, `all_time`, or pass a custom `DateRange::fromPreset('custom', '2026-12-01', '2026-12-09')`.

---

## Optional JS Beacon (Outbound Clicks & Session Duration)

To track **Outbound Link Clicks** and accurate **Session Duration** when visitors leave a tab, include the lightweight (~1 KB) Blade component right before `</body>` in your layout:

```blade
<x-utm-analytics::beacon-script />
```

The beacon also sends the visitor's screen size (for the **Screens** breakdown). Tracking without the beacon still works. Only the screen data is missing.

The beacon is safe with Livewire's `wire:navigate`. It initialises once per page load, so events aren't duplicated when Livewire re-runs body scripts.

---

## Configuration

Key options in `config/utm-analytics.php`:

```php
return [
    'enabled' => env('UTM_ANALYTICS_ENABLED', true),
    'table_prefix' => env('UTM_ANALYTICS_TABLE_PREFIX', 'utm_analytics_'),

    'queue' => [
        'enabled' => env('UTM_ANALYTICS_QUEUE_ENABLED', true),
        'connection' => env('UTM_ANALYTICS_QUEUE_CONNECTION', null),
        'name' => env('UTM_ANALYTICS_QUEUE_NAME', 'default'),
    ],

    'auto_register_middleware' => true,
    'session_timeout_minutes' => 30,
    'ignore_bots' => true,
    'retention_days' => env('UTM_ANALYTICS_RETENTION_DAYS', 365),

    'excluded_paths' => [
        'admin', 'admin/*', 'filament/*', 'livewire/*',
        'horizon', 'horizon/*', 'telescope/*', 'api/*',
    ],

    // Rules for the "Channels" breakdown (Paid, Email, Social, Organic Search, Referral, Campaign, Direct).
    // Edit these lists to match the mediums and referrer domains you use.
    'channels' => [
        'paid_mediums' => ['cpc', 'ppc', 'paid', 'paidsearch', 'paid_social', 'display', 'banner', 'retargeting'],
        'email_mediums' => ['email', 'e-mail', 'newsletter', 'mail'],
        'social_mediums' => ['social', 'social_media', 'whatsapp', 'telegram', 'facebook', 'instagram', 'linkedin'],
        'organic_mediums' => ['organic'],
        'social_domains' => ['facebook.com', 'instagram.com', 't.co', 'x.com', 'linkedin.com', 'youtube.com'],
        'search_domains' => ['google.*', 'bing.com', 'duckduckgo.com', 'yahoo.*'],
    ],

    // CSV export from the Filament dashboard.
    'export' => [
        'enabled' => env('UTM_ANALYTICS_EXPORT_ENABLED', true),
        'ability' => env('UTM_ANALYTICS_EXPORT_ABILITY', null), // Optional Gate ability, e.g. "export_utm_analytics"
    ],
];
```

> The full published file includes more options (`cookie_name`, `beacon_path`, `cache_ttl`, and so on). Check the published `config/utm-analytics.php` for the complete list.

### Channels with `getChannels()`

```php
UtmAnalytics::getChannels('past_30_days');
// [['label' => 'Organic Search', 'visitors' => 420], ['label' => 'Paid', 'visitors' => 130], ...]
```

---

## Upgrading

### From v1.0.x to v1.1.0

v1.1.0 adds two columns to the sessions table (`screen_resolution` and `language`). Fresh installs get them automatically. Existing installs need to publish and run the new migration:

```bash
composer update lt-25/laravel-utm-analytics
php artisan vendor:publish --tag="utm-analytics-migrations"
php artisan migrate
```

`vendor:publish` only copies migrations that aren't already in your app, so running it again is safe and won't duplicate anything.

If you have published the old dashboard Blade views (`resources/views/vendor/utm-analytics/...`), delete them. The dashboard now uses Filament widgets, and the published views are no longer used.

Optional: publish the updated config to get the new `channels` and `export` options:

```bash
php artisan vendor:publish --tag="utm-analytics-config"
```

If you don't re-publish, the package uses its built-in defaults for these options.

### From v1.1.0 to v1.1.1

Run `composer update lt-25/laravel-utm-analytics`. No migration or re-publish is needed. This release fixes duplicate beacon events on pages that use Livewire's `wire:navigate`. If you added the beacon to your layout on v1.1.0, the fix applies automatically.

### From v1.2.x to v1.3.0

v1.3.0 adds **Conversion Funnels**, **UTM Link Builder** (with custom query params), **UTM Conversion Attribution**, **Event Metadata filtering**, **Query Caching (`cache_ttl`)**, **Live Stats Auto-Refresh (`polling_interval`)**, and **Chart Period Comparison**.

Publish and run the new migration (creates `utm_analytics_funnels`, `utm_analytics_links`, and adds `custom_params` to `utm_analytics_sessions`):

```bash
composer update lt-25/laravel-utm-analytics
php artisan vendor:publish --tag="utm-analytics-migrations"
php artisan migrate
```

---

## Data Pruning

Schedule the built-in prune command in `routes/console.php` to automatically clean up records older than `retention_days`:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('utm-analytics:prune')->daily();
```

Or run manually with a custom day override:

```bash
php artisan utm-analytics:prune --days=90
```

---

## Testing

```bash
composer test
```

Format code with Laravel Pint:

```bash
composer format
```

---

## Contributing

Contributions, issues, and feature requests are welcome! Feel free to open an issue or submit a pull request.

If you find this package useful, please consider giving it a star on GitHub!

## License

The MIT License (MIT). Please see [LICENSE](LICENSE) for more information.
