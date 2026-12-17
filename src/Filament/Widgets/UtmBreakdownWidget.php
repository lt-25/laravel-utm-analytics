<?php

namespace Lt25\UtmAnalytics\Filament\Widgets;

use Lt25\UtmAnalytics\Support\AnalyticsFilter;

class UtmBreakdownWidget extends AnalyticsWidget
{
    /** @var array<string, string> */
    public const TABS = [
        'utm_source' => 'Sources',
        'utm_medium' => 'Mediums',
        'utm_campaign' => 'Campaigns',
    ];

    protected string $view = 'utm-analytics::filament.widgets.utm-breakdown';

    public string $utmTab = 'utm_source';

    public string $utmSearch = '';

    public bool $showModal = false;

    /**
     * Ask the parent dashboard to filter by this UTM value.
     */
    public function applyUtmFilter(string $label): void
    {
        $dimension = array_key_exists($this->utmTab, self::TABS) ? $this->utmTab : 'utm_source';

        $this->dispatch(
            'utm-analytics-apply-utm-filter',
            dimension: $dimension,
            value: AnalyticsFilter::valueFromLabel($label),
        );
    }

    public function clearUtmFilters(): void
    {
        $this->dispatch('utm-analytics-clear-utm-filters');
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $range = $this->range();
        $tab = array_key_exists($this->utmTab, self::TABS) ? $this->utmTab : 'utm_source';
        $filter = $this->filter();
        $activeValue = match ($tab) {
            'utm_medium' => $filter->utmMedium,
            'utm_campaign' => $filter->utmCampaign,
            default => $filter->utmSource,
        };

        return [
            'tabs' => self::TABS,
            'activeTab' => $tab,
            'rows' => $this->rankedRows($this->queries()->getUtmBreakdown($range, $tab, null, 10, $filter), 'visitors', 'percentage'),
            'modalRows' => $this->showModal
                ? $this->rankedRows($this->queries()->getUtmBreakdown($range, $tab, $this->utmSearch, 100, $filter), 'visitors', 'percentage')
                : [],
            'modalTitle' => 'UTM '.self::TABS[$tab].' breakdown',
            'filterable' => true,
            'activeFilterLabel' => AnalyticsFilter::labelFromValue($activeValue),
            'hasAnyUtmFilter' => ! $filter->isEmpty(),
        ];
    }
}
