<?php

namespace Lt25\UtmAnalytics\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Lt25\UtmAnalytics\Filament\UtmAnalyticsPlugin;
use Lt25\UtmAnalytics\Services\AnalyticsQueryService;
use Lt25\UtmAnalytics\Support\DateRange;
use UnitEnum;

class UtmAnalyticsDashboard extends Page
{
    protected string $view = 'utm-analytics::filament.pages.utm-analytics-dashboard';

    public string $preset = 'past_7_days';

    public ?string $customStart = null;

    public ?string $customEnd = null;

    public string $utmTab = 'utm_source';

    public string $utmSearch = '';

    public bool $showUtmModal = false;

    public string $pagesTab = 'pages';

    public string $techTab = 'os';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return UtmAnalyticsPlugin::get()->getNavigationGroup();
    }

    public static function getNavigationLabel(): string
    {
        return UtmAnalyticsPlugin::get()->getNavigationLabel();
    }

    public static function getNavigationSort(): ?int
    {
        return UtmAnalyticsPlugin::get()->getNavigationSort();
    }

    public static function getNavigationIcon(): string|BackedEnum|null
    {
        return UtmAnalyticsPlugin::get()->getNavigationIcon();
    }

    public function getTitle(): string
    {
        return UtmAnalyticsPlugin::get()->getNavigationLabel();
    }

    public function getDateRange(): DateRange
    {
        return DateRange::fromPreset($this->preset, $this->customStart, $this->customEnd);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $service = app(AnalyticsQueryService::class);
        $range = $this->getDateRange();

        return [
            'presets' => DateRange::presets(),
            'overview' => $service->getOverview($range),
            'timeSeries' => $service->getTimeSeries($range),
            'utmRows' => $service->getUtmBreakdown($range, $this->utmTab, null, 10),
            'utmModalRows' => $this->showUtmModal
                ? $service->getUtmBreakdown($range, $this->utmTab, $this->utmSearch, 100)
                : collect(),
            'pages' => $service->getPages($range, $this->pagesTab, 10),
            'referrers' => $service->getReferrers($range, 10),
            'events' => $service->getEvents($range, 10),
            'countries' => $service->getTechBreakdown($range, 'country', 10),
            'techRows' => $service->getTechBreakdown($range, $this->techTab, 10),
            'heatmap' => $service->getWeekdayHeatmap($range),
        ];
    }

    public function formatDuration(int $seconds): string
    {
        $minutes = intdiv($seconds, 60);
        $remaining = $seconds % 60;

        if ($minutes === 0) {
            return "{$remaining}s";
        }

        return "{$minutes}m {$remaining}s";
    }
}
