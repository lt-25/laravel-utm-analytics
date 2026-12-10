# Laravel UTM Analytics (`lt-25/laravel-utm-analytics`)

Privacy-friendly, self-hosted UTM & lightweight analytics tracking for **Laravel 11 / 12 / 13** with an optional **Filament 4 / 5** dashboard plugin.

Works seamlessly in **standard Laravel apps (without Filament)** and **Filament admin panels**.

## Features

- Automatic UTM capture (`utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, `utm_content`)
- Unique Visitors (privacy-safe daily rotating hash), Page Views, Sessions, Bounce Rate, Session Duration
- Queue-backed recording (zero impact on page load times, Horizon compatible)
- Built-in bot/crawler filtering & configurable excluded paths
- Referrers, Top/Entry/Exit Pages, OS/Browser/Device & Country (`CF-IPCountry`) breakdowns
- Custom conversion events (`UtmAnalytics::trackEvent(...)`) + optional tiny JS beacon for outbound clicks & duration
- Optional **Filament 5 Plugin** (`UtmAnalyticsPlugin::make()`) with date range presets, KPI cards, trend chart, searchable UTM modal, and dark mode

## Installation

```bash
composer require lt-25/laravel-utm-analytics
```

Publish config and migrations:

```bash
php artisan vendor:publish --tag="utm-analytics-config"
php artisan vendor:publish --tag="utm-analytics-migrations"
php artisan migrate
```

## Usage (Filament 5)

Register the plugin in your `AdminPanelProvider.php`:

```php
use Lt25\UtmAnalytics\Filament\UtmAnalyticsPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        ->plugins([
            UtmAnalyticsPlugin::make()
                ->navigationGroup('Analytics')
                ->navigationLabel('UTM Analytics')
                ->navigationSort(10),
        ]);
}
```

## Usage (Standard Laravel — Without Filament)

Use the `UtmAnalytics` facade anywhere in your controllers, Livewire components, or API endpoints:

```php
use Lt25\UtmAnalytics\Facades\UtmAnalytics;

// Track custom conversion goals
UtmAnalytics::trackEvent('job_applied', ['job_id' => $job->id]);

// Query analytics data
$overview = UtmAnalytics::getOverview('past_7_days');
$utmSources = UtmAnalytics::getUtmBreakdown('past_30_days', 'utm_source');
$topPages = UtmAnalytics::getPages('past_7_days', 'pages');
$referrers = UtmAnalytics::getReferrers('past_7_days');
```

## Optional JS Beacon (Outbound Clicks & Accurate Duration)

Include the lightweight Blade component before `</body>` in your layout:

```blade
<x-utm-analytics::beacon-script />
```

## Pruning Old Data

Schedule the built-in prune command in `routes/console.php`:

```php
Schedule::command('utm-analytics:prune')->daily();
```

## License

MIT
