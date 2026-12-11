<?php

namespace Lt25\UtmAnalytics\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Lt25\UtmAnalytics\Filament\UtmAnalyticsPlugin;
use Lt25\UtmAnalytics\Models\AnalyticsFunnel;
use Lt25\UtmAnalytics\Models\AnalyticsLink;
use UnitEnum;

class AnalyticsSettingsPage extends Page
{
    protected string $view = 'utm-analytics::filament.pages.analytics-settings';

    protected static ?string $slug = 'utm-analytics/settings';

    protected static ?string $navigationLabel = 'Settings';

    protected static ?string $title = 'Analytics Settings';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return UtmAnalyticsPlugin::get()->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        $base = UtmAnalyticsPlugin::get()->getNavigationSort();

        return $base !== null ? $base + 5 : null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'funnelsUrl' => $this->safeUrl(FunnelsPage::class),
            'utmBuilderUrl' => $this->safeUrl(UtmBuilderPage::class),
            'funnelsCount' => AnalyticsFunnel::query()->count(),
            'linksCount' => AnalyticsLink::query()->count(),
            'configSummary' => [
                'Tracking enabled' => config('utm-analytics.enabled', true) ? 'Yes' : 'No',
                'Queue enabled' => config('utm-analytics.queue.enabled', true) ? 'Yes' : 'No',
                'Cache TTL' => ((int) config('utm-analytics.cache_ttl', 60)).'s',
                'Polling interval' => (string) (config('utm-analytics.polling_interval') ?? 'Disabled'),
                'Retention days' => (string) (config('utm-analytics.retention_days') ?? 'Forever'),
                'Tracked custom params' => implode(', ', (array) config('utm-analytics.tracked_query_params', [])) ?: 'None',
            ],
        ];
    }

    /**
     * @param  class-string<Page>  $pageClass
     */
    protected function safeUrl(string $pageClass): string
    {
        try {
            return $pageClass::getUrl();
        } catch (\Throwable) {
            return '#';
        }
    }
}
