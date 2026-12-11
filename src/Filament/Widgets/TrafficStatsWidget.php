<?php

namespace Lt25\UtmAnalytics\Filament\Widgets;

use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Lt25\UtmAnalytics\Services\AnalyticsQueryService;
use Lt25\UtmAnalytics\Support\AnalyticsFilter;
use Lt25\UtmAnalytics\Support\DateRange;

class TrafficStatsWidget extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected function getPollingInterval(): ?string
    {
        $interval = config('utm-analytics.polling_interval', '30s');

        return is_string($interval) && $interval !== '' ? $interval : null;
    }

    protected function getStats(): array
    {
        $range = DateRange::fromFilters($this->pageFilters);
        $filter = AnalyticsFilter::fromArray($this->pageFilters);
        $queries = app(AnalyticsQueryService::class);
        $overview = $queries->getOverview($range, $filter);
        $series = $queries->getTimeSeries($range, $filter);
        $activeNow = $queries->getActiveVisitors(30, $filter);

        return [
            Stat::make('Active Now', number_format($activeNow))
                ->description('Visitors in last 30 min')
                ->descriptionIcon('heroicon-m-signal')
                ->descriptionColor($activeNow > 0 ? 'success' : 'gray'),
            $this->metric('Unique Visitors', number_format($overview['unique_visitors']), $overview['unique_visitors_change'])
                ->chart($series['visitors']),
            $this->metric('Page Views', number_format($overview['page_views']), $overview['page_views_change'])
                ->chart($series['page_views']),
            $this->metric('Sessions', number_format($overview['sessions']), $overview['sessions_change']),
            $this->metric('Bounce Rate', $overview['bounce_rate'].'%', $overview['bounce_rate_change'], lowerIsBetter: true, unit: 'pts'),
            $this->metric('Avg. Session Duration', $this->formatDuration($overview['avg_duration_seconds']), $overview['avg_duration_change']),
        ];
    }

    protected function metric(
        string $label,
        string $value,
        float $change,
        bool $lowerIsBetter = false,
        string $unit = '%',
    ): Stat {
        $isGood = $lowerIsBetter ? $change <= 0 : $change >= 0;
        $isUp = $change >= 0;
        $sign = $change > 0 ? '+' : '';

        return Stat::make($label, $value)
            ->description($sign.$change.$unit.' vs previous period')
            ->descriptionIcon($isUp ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
            ->descriptionColor($isGood ? 'success' : 'danger');
    }

    protected function formatDuration(int $seconds): string
    {
        $minutes = intdiv($seconds, 60);
        $remaining = $seconds % 60;

        return $minutes === 0 ? "{$remaining}s" : "{$minutes}m {$remaining}s";
    }
}
