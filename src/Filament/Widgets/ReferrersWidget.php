<?php

namespace Lt25\UtmAnalytics\Filament\Widgets;

class ReferrersWidget extends AnalyticsWidget
{
    /** @var array<string, string> */
    public const TABS = [
        'referrers' => 'Referrers',
        'channels' => 'Channels',
    ];

    protected string $view = 'utm-analytics::filament.widgets.referrers';

    public string $referrersTab = 'referrers';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $tab = array_key_exists($this->referrersTab, self::TABS) ? $this->referrersTab : 'referrers';
        $queries = $this->queries();
        $range = $this->range();

        $rows = $tab === 'channels'
            ? $queries->getChannels($range, 10, $this->filter())
            : $queries->getReferrers($range, 10, $this->filter());

        return [
            'tabs' => self::TABS,
            'activeTab' => $tab,
            'rows' => $this->rankedRows($rows, 'visitors'),
        ];
    }
}
