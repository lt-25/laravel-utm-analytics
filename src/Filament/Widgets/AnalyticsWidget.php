<?php

namespace Lt25\UtmAnalytics\Filament\Widgets;

use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;
use Lt25\UtmAnalytics\Services\AnalyticsQueryService;
use Lt25\UtmAnalytics\Support\DateRange;

/**
 * Shared base for the analytics cards. Receives the dashboard's date filters via `pageFilters`.
 */
abstract class AnalyticsWidget extends Widget
{
    use InteractsWithPageFilters;

    protected int|string|array $columnSpan = 1;

    protected function range(): DateRange
    {
        return DateRange::fromFilters($this->pageFilters);
    }

    protected function queries(): AnalyticsQueryService
    {
        return app(AnalyticsQueryService::class);
    }

    /**
     * Normalises rows for the ranked list partial and computes relative bar widths.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return list<array{label: string, value: int, percent: float|null, bar: float}>
     */
    protected function rankedRows(Collection $rows, string $valueKey, ?string $percentKey = null): array
    {
        $max = max(1, (int) $rows->max($valueKey));

        return $rows
            ->map(fn (array $row): array => [
                'label' => (string) $row['label'],
                'value' => (int) $row[$valueKey],
                'percent' => $percentKey !== null ? (float) $row[$percentKey] : null,
                'bar' => round(((int) $row[$valueKey] / $max) * 100, 2),
            ])
            ->values()
            ->all();
    }
}
