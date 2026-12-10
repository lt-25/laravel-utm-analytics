<?php

namespace Lt25\UtmAnalytics\Filament\Widgets;

class EventsConversionsWidget extends AnalyticsWidget
{
    protected string $view = 'utm-analytics::filament.widgets.events-conversions';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'rows' => $this->rankedRows($this->queries()->getEvents($this->range(), 10, $this->filter()), 'count'),
        ];
    }
}
