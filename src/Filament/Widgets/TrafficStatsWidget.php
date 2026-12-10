<?php

namespace Lt25\UtmAnalytics\Filament\Widgets;

use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Lt25\UtmAnalytics\Services\AnalyticsQueryService;
use Lt25\UtmAnalytics\Support\DateRange;

class TrafficStatsWidget extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected function getStats(): array
    {
        $range = DateRange::fromFilters($this->pageFilters);
        $queries = app(AnalyticsQueryService::class);
        $overview = $queries->getOverview($range);
        $series = $queries->getTimeSeries($range);

        return [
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
