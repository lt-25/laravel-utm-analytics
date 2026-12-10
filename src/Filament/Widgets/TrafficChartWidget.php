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

    protected ?string $heading = 'Traffic trend';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '18rem';

    /** Line/bar toggle. Filament renders this as a dropdown in the widget header. */
    public ?string $filter = 'line';

    protected function getFilters(): ?array
    {
        return [
            'line' => 'Line',
            'bar' => 'Bar',
        ];
    }

    protected function getType(): string
    {
        return $this->filter === 'bar' ? 'bar' : 'line';
    }

    protected function getData(): array
    {
        $series = app(AnalyticsQueryService::class)->getTimeSeries(
            DateRange::fromFilters($this->pageFilters),
            AnalyticsFilter::fromArray($this->pageFilters),
        );
        $isLine = $this->getType() === 'line';

        return [
            'datasets' => [
                [
                    'label' => 'Unique visitors',
                    'data' => $series['visitors'],
                    'borderColor' => '#10b981',
                    'backgroundColor' => $isLine ? 'rgba(16, 185, 129, 0.15)' : 'rgba(16, 185, 129, 0.75)',
                    'fill' => $isLine,
                    'tension' => 0.3,
                ],
                [
                    'label' => 'Page views',
                    'data' => $series['page_views'],
                    'borderColor' => '#6366f1',
                    'backgroundColor' => $isLine ? 'rgba(99, 102, 241, 0.10)' : 'rgba(99, 102, 241, 0.6)',
                    'fill' => false,
                    'tension' => 0.3,
                ],
            ],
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
