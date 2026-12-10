<?php

namespace Lt25\UtmAnalytics\Filament\Widgets;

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
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $range = $this->range();
        $tab = array_key_exists($this->utmTab, self::TABS) ? $this->utmTab : 'utm_source';

        return [
            'tabs' => self::TABS,
            'activeTab' => $tab,
            'rows' => $this->rankedRows($this->queries()->getUtmBreakdown($range, $tab, null, 10, $this->filter()), 'visitors', 'percentage'),
            'modalRows' => $this->showModal
                ? $this->rankedRows($this->queries()->getUtmBreakdown($range, $tab, $this->utmSearch, 100, $this->filter()), 'visitors', 'percentage')
                : [],
            'modalTitle' => 'UTM '.self::TABS[$tab].' breakdown',
        ];
    }
}
