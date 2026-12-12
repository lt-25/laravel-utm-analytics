<?php

namespace Lt25\UtmAnalytics\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Lt25\UtmAnalytics\Services\AnalyticsQueryService;
use Lt25\UtmAnalytics\Support\AnalyticsFilter;
use Lt25\UtmAnalytics\Support\DateRange;

class TrafficChartWidget extends ChartWidget
{
    use InteractsWithPageFilters;

    protected string $view = 'utm-analytics::filament.widgets.traffic-chart';

    protected ?string $heading = 'Traffic trend';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '18rem';

    /** Line/bar toggle with optional previous-period comparison overlay. */
    public ?string $filter = 'line';

    protected function getFilters(): ?array
    {
        return [
            'line' => 'Line',
            'line_compare' => 'Line (compare previous)',
            'bar' => 'Bar',
            'bar_compare' => 'Bar (compare previous)',
        ];
    }

    protected function getType(): string
    {
        return str_starts_with((string) $this->filter, 'bar') ? 'bar' : 'line';
    }

    public function updatedFilter(): void
    {
        // Drop cached datasets so the remounted Chart.js instance gets fresh bar/line styles.
        $this->cachedData = null;
        $this->dataChecksum = $this->generateDataChecksum();
    }

    protected function getData(): array
    {
        $range = DateRange::fromFilters($this->pageFilters);
        $utmFilter = AnalyticsFilter::fromArray($this->pageFilters);
        $queries = app(AnalyticsQueryService::class);
        $series = $queries->getTimeSeries($range, $utmFilter);
        $isLine = $this->getType() === 'line';
        $compare = str_ends_with((string) $this->filter, '_compare');

        $datasets = [
            [
                'label' => 'Unique visitors',
                'data' => $series['visitors'],
                'borderColor' => '#10b981',
                'backgroundColor' => $isLine ? 'rgba(16, 185, 129, 0.16)' : 'rgba(16, 185, 129, 0.85)',
                'borderRadius' => $isLine ? 0 : 6,
                'borderWidth' => 2,
                'fill' => $isLine,
                'tension' => 0.35,
            ],
            [
                'label' => 'Page views',
                'data' => $series['page_views'],
                'borderColor' => '#6366f1',
                'backgroundColor' => $isLine ? 'rgba(99, 102, 241, 0.10)' : 'rgba(99, 102, 241, 0.7)',
                'borderRadius' => $isLine ? 0 : 6,
                'borderWidth' => 2,
                'fill' => false,
                'tension' => 0.35,
            ],
        ];

        if ($compare) {
            $previous = $queries->getTimeSeries($range->previousPeriod(), $utmFilter);
            $datasets[] = [
                'label' => 'Previous period visitors',
                'data' => array_slice(array_pad($previous['visitors'], count($series['labels']), 0), 0, count($series['labels'])),
                'borderColor' => '#9ca3af',
                'backgroundColor' => 'rgba(156, 163, 175, 0.25)',
                'borderDash' => [5, 5],
                'fill' => false,
                'tension' => 0.3,
            ];
        }

        return [
            'datasets' => $datasets,
            'labels' => $series['labels'],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]],
            ],
            'plugins' => [
                'legend' => ['position' => 'bottom'],
            ],
        ];
    }
}
