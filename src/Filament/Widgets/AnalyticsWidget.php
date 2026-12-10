<?php

namespace Lt25\UtmAnalytics\Filament\Widgets;

use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;
use Lt25\UtmAnalytics\Services\AnalyticsQueryService;
use Lt25\UtmAnalytics\Support\AnalyticsFilter;
use Lt25\UtmAnalytics\Support\DateRange;

/**
 * Shared base for the analytics cards. Receives the dashboard's date & UTM filters via `pageFilters`.
 */
abstract class AnalyticsWidget extends Widget
{
    use InteractsWithPageFilters;

    protected int|string|array $columnSpan = 1;

    protected function range(): DateRange
    {
        return DateRange::fromFilters($this->pageFilters);
    }

    protected function filter(): AnalyticsFilter
    {
        return AnalyticsFilter::fromArray($this->pageFilters);
    }

    protected function queries(): AnalyticsQueryService
    {
        return app(AnalyticsQueryService::class);
    }

    /**
     * Normalises rows for the ranked list partial, computes share % and relative bar widths.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return list<array{label: string, value: int, percent: float|null, bar: float}>
     */
    protected function rankedRows(Collection $rows, string $valueKey, ?string $percentKey = null): array
    {
        $max = max(1, (int) $rows->max($valueKey));
        $total = (int) $rows->sum($valueKey);

        return $rows
            ->map(function (array $row) use ($valueKey, $percentKey, $max, $total): array {
                $value = (int) $row[$valueKey];
                $percent = $percentKey !== null
                    ? (float) $row[$percentKey]
                    : ($total > 0 ? round(($value / $total) * 100, 1) : 0.0);

                return [
                    'label' => (string) $row['label'],
                    'value' => $value,
                    'percent' => $percent,
                    'bar' => round(($value / $max) * 100, 2),
                ];
            })
            ->values()
            ->all();
    }
}
