<?php

namespace Lt25\UtmAnalytics\Filament\Widgets;

class PagesWidget extends AnalyticsWidget
{
    /** @var array<string, string> */
    public const TABS = [
        'pages' => 'Pages',
        'entry' => 'Entry',
        'exit' => 'Exit',
        'hostname' => 'Hostname',
    ];

    protected string $view = 'utm-analytics::filament.widgets.pages';

    public string $pagesTab = 'pages';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $tab = array_key_exists($this->pagesTab, self::TABS) ? $this->pagesTab : 'pages';

        return [
            'tabs' => self::TABS,
            'activeTab' => $tab,
            'rows' => $this->rankedRows($this->queries()->getPages($this->range(), $tab, 10, $this->filter()), 'count'),
        ];
    }
}
