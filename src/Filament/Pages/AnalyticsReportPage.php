<?php

namespace Lt25\UtmAnalytics\Filament\Pages;

use Filament\Actions\Action;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Lt25\UtmAnalytics\Filament\UtmAnalyticsPlugin;
use Lt25\UtmAnalytics\Services\AnalyticsExporter;
use Lt25\UtmAnalytics\Services\AnalyticsQueryService;
use Lt25\UtmAnalytics\Support\DateRange;
use UnitEnum;

abstract class AnalyticsReportPage extends Page
{
    protected string $view = 'utm-analytics::filament.pages.analytics-report';

    public string $preset = 'past_7_days';

    public ?string $customStart = null;

    public ?string $customEnd = null;

    public string $search = '';

    public string $activeTab = '';

    public int $page = 1;

    public int $perPage = 25;

    public function mount(): void
    {
        if ($this->activeTab === '' || ! array_key_exists($this->activeTab, static::tabs())) {
            $this->activeTab = (string) array_key_first(static::tabs());
        }
    }

    /**
     * @return array<string, string> tab key (also dataset key) => label
     */
    abstract public static function tabs(): array;

    abstract protected static function navigationSortOffset(): int;

    /**
     * @return array{
     *     mode: 'ranked'|'events',
     *     valueHeader: string,
     *     rows: list<array<string, mixed>>,
     *     total: int
     * }
     */
    abstract protected function fetchReport(DateRange $range, string $tab, ?string $search): array;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return UtmAnalyticsPlugin::get()->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        $base = UtmAnalyticsPlugin::get()->getNavigationSort();

        return $base !== null ? $base + static::navigationSortOffset() : null;
    }

    public function setTab(string $tab): void
    {
        if (array_key_exists($tab, static::tabs())) {
            $this->activeTab = $tab;
            $this->page = 1;
        }
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedPreset(): void
    {
        $this->page = 1;
    }

    public function nextPage(): void
    {
        $this->page++;
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function getAnalyticsRange(): DateRange
    {
        return DateRange::fromPreset($this->preset, $this->customStart, $this->customEnd);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $tabs = static::tabs();
        $tab = array_key_exists($this->activeTab, $tabs)
            ? $this->activeTab
            : (string) array_key_first($tabs);

        $search = trim($this->search) !== '' ? trim($this->search) : null;
        $report = $this->fetchReport($this->getAnalyticsRange(), $tab, $search);

        $total = $report['total'];
        $lastPage = max(1, (int) ceil($total / $this->perPage));
        $currentPage = min($this->page, $lastPage);
        $offset = ($currentPage - 1) * $this->perPage;
        $paginatedRows = array_slice($report['rows'], $offset, $this->perPage);

        return [
            'tabs' => $tabs,
            'activeTab' => $tab,
            'presets' => DateRange::presets(),
            'mode' => $report['mode'],
            'valueHeader' => $report['valueHeader'],
            'rows' => $paginatedRows,
            'total' => $total,
            'currentPage' => $currentPage,
            'lastPage' => $lastPage,
            'from' => $total > 0 ? $offset + 1 : 0,
            'to' => min($offset + $this->perPage, $total),
        ];
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        if (! config('utm-analytics.export.enabled', true)) {
            return [];
        }

        return [
            Action::make('exportCsv')
                ->label('Export CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->visible(fn (): bool => $this->canExportAnalytics())
                ->action(fn () => app(AnalyticsExporter::class)->stream(
                    $this->getAnalyticsRange(),
                    $this->activeTab !== '' ? $this->activeTab : (string) array_key_first(static::tabs()),
                )),
        ];
    }

    protected function canExportAnalytics(): bool
    {
        $ability = config('utm-analytics.export.ability');

        if (blank($ability)) {
            return true;
        }

        return (bool) auth()->user()?->can($ability);
    }

    protected function queries(): AnalyticsQueryService
    {
        return app(AnalyticsQueryService::class);
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return list<array{label: string, value: int, percent: float, bar: float}>
     */
    protected function formatRankedRows(Collection $rows, string $valueKey, ?string $percentKey = null): array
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
