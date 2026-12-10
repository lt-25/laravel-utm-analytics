<?php

namespace Lt25\UtmAnalytics\Filament\Widgets;

class TechWidget extends AnalyticsWidget
{
    /** @var array<string, string> */
    public const TABS = [
        'os' => 'OS',
        'browser' => 'Browsers',
        'device' => 'Platforms',
        'screen_resolution' => 'Screens',
    ];

    protected string $view = 'utm-analytics::filament.widgets.tech';

    public string $techTab = 'os';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $tab = array_key_exists($this->techTab, self::TABS) ? $this->techTab : 'os';

        return [
            'tabs' => self::TABS,
            'activeTab' => $tab,
            'rows' => $this->rankedRows($this->queries()->getTechBreakdown($this->range(), $tab, 10, $this->filter()), 'visitors'),
        ];
    }
}
