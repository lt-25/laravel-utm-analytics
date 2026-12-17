<?php

namespace Lt25\UtmAnalytics\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\On;
use Lt25\UtmAnalytics\Filament\UtmAnalyticsPlugin;
use Lt25\UtmAnalytics\Filament\Widgets\EventsConversionsWidget;
use Lt25\UtmAnalytics\Filament\Widgets\GeoWidget;
use Lt25\UtmAnalytics\Filament\Widgets\PagesWidget;
use Lt25\UtmAnalytics\Filament\Widgets\ReferrersWidget;
use Lt25\UtmAnalytics\Filament\Widgets\TechWidget;
use Lt25\UtmAnalytics\Filament\Widgets\TrafficChartWidget;
use Lt25\UtmAnalytics\Filament\Widgets\TrafficStatsWidget;
use Lt25\UtmAnalytics\Filament\Widgets\UtmBreakdownWidget;
use Lt25\UtmAnalytics\Filament\Widgets\WeekdaysHeatmapWidget;
use Lt25\UtmAnalytics\Services\AnalyticsExporter;
use Lt25\UtmAnalytics\Services\AnalyticsQueryService;
use Lt25\UtmAnalytics\Support\AnalyticsFilter;
use Lt25\UtmAnalytics\Support\DateRange;
use UnitEnum;

class UtmAnalyticsDashboard extends Dashboard
{
    use HasFiltersForm;

    /** Keeps the original URL (`/utm-analytics-dashboard`) so existing bookmarks still work. */
    protected static string $routePath = '/utm-analytics-dashboard';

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

    public function getTitle(): string|Htmlable
    {
        return UtmAnalyticsPlugin::get()->getNavigationLabel();
    }

    /**
     * @return int|array<string, int>
     */
    public function getColumns(): int|array
    {
        return ['default' => 1, 'lg' => 2];
    }

    /**
     * @return array<class-string>
     */
    public function getWidgets(): array
    {
        return [
            TrafficStatsWidget::class,
            TrafficChartWidget::class,
            UtmBreakdownWidget::class,
            EventsConversionsWidget::class,
            PagesWidget::class,
            ReferrersWidget::class,
            TechWidget::class,
            GeoWidget::class,
            WeekdaysHeatmapWidget::class,
        ];
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'md' => 2, 'xl' => 4])
            ->components([
                Select::make('preset')
                    ->label('Date range')
                    ->options(DateRange::presets())
                    ->default('past_7_days')
                    ->native(false)
                    ->live(),
                DatePicker::make('customStart')
                    ->label('Start date')
                    ->visible(fn (Get $get): bool => $get('preset') === 'custom')
                    ->live(),
                DatePicker::make('customEnd')
                    ->label('End date')
                    ->visible(fn (Get $get): bool => $get('preset') === 'custom')
                    ->live(),
                Select::make('utm_source')
                    ->label('UTM source')
                    ->placeholder('All sources')
                    ->options(fn (): array => app(AnalyticsQueryService::class)->getFilterOptions($this->getAnalyticsRange())['sources'])
                    ->searchable()
                    ->native(false)
                    ->live(),
                Select::make('utm_medium')
                    ->label('UTM medium')
                    ->placeholder('All mediums')
                    ->options(fn (): array => app(AnalyticsQueryService::class)->getFilterOptions($this->getAnalyticsRange())['mediums'])
                    ->searchable()
                    ->native(false)
                    ->live(),
                Select::make('utm_campaign')
                    ->label('UTM campaign')
                    ->placeholder('All campaigns')
                    ->options(fn (): array => app(AnalyticsQueryService::class)->getFilterOptions($this->getAnalyticsRange())['campaigns'])
                    ->searchable()
                    ->native(false)
                    ->live(),
            ]);
    }

    /**
     * Apply a single UTM dimension from the breakdown widget (click-to-filter).
     * Date range is preserved; other UTM dimensions are cleared for a clean drill-down.
     */
    #[On('utm-analytics-apply-utm-filter')]
    public function applyUtmFilter(string $dimension, string $value): void
    {
        $allowed = ['utm_source', 'utm_medium', 'utm_campaign'];

        if (! in_array($dimension, $allowed, true) || $value === '') {
            return;
        }

        $filters = $this->filters ?? [];

        foreach ($allowed as $key) {
            $filters[$key] = null;
        }

        $filters[$dimension] = $value;
        $this->filters = $filters;

        if (method_exists($this, 'getFiltersForm')) {
            $this->getFiltersForm()->fill($this->filters);
        }

        $this->updatedFilters();

        Notification::make()
            ->title('Filter applied')
            ->body(sprintf(
                '%s = %s',
                str_replace('utm_', '', $dimension),
                AnalyticsFilter::labelFromValue($value) ?? $value,
            ))
            ->success()
            ->send();
    }

    #[On('utm-analytics-clear-utm-filters')]
    public function clearUtmFilters(): void
    {
        $filters = $this->filters ?? [];

        foreach (['utm_source', 'utm_medium', 'utm_campaign'] as $key) {
            $filters[$key] = null;
        }

        $this->filters = $filters;

        if (method_exists($this, 'getFiltersForm')) {
            $this->getFiltersForm()->fill($this->filters);
        }

        $this->updatedFilters();
    }

    public function getAnalyticsRange(): DateRange
    {
        return DateRange::fromFilters($this->filters);
    }

    public function getAnalyticsFilter(): AnalyticsFilter
    {
        return AnalyticsFilter::fromArray($this->filters);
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
                ->schema([
                    Select::make('dataset')
                        ->label('Dataset')
                        ->options(AnalyticsExporter::datasets())
                        ->default('overview')
                        ->required()
                        ->native(false),
                ])
                ->action(fn (array $data) => app(AnalyticsExporter::class)->stream(
                    $this->getAnalyticsRange(),
                    (string) $data['dataset'],
                    $this->getAnalyticsFilter(),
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
}
