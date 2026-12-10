<?php

namespace Lt25\UtmAnalytics\Filament\Widgets;

class GeoWidget extends AnalyticsWidget
{
    /** @var array<string, string> */
    public const TABS = [
        'country' => 'Countries',
        'language' => 'Languages',
    ];

    protected string $view = 'utm-analytics::filament.widgets.geo';

    public string $geoTab = 'country';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $tab = array_key_exists($this->geoTab, self::TABS) ? $this->geoTab : 'country';

        return [
            'tabs' => self::TABS,
            'activeTab' => $tab,
            'rows' => $this->rankedRows($this->queries()->getTechBreakdown($this->range(), $tab, 10, $this->filter()), 'visitors'),
        ];
    }
}
