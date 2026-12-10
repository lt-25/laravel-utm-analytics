<?php

namespace Lt25\UtmAnalytics\Filament\Pages;

use BackedEnum;
use Lt25\UtmAnalytics\Support\DateRange;

class EventsAndGoalsPage extends AnalyticsReportPage
{
    protected static ?string $slug = 'utm-analytics/events';

    protected static ?string $navigationLabel = 'Events & Goals';

    protected static ?string $title = 'Events & Goals';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-bolt';

    public static function tabs(): array
    {
        return [
            'events' => 'Summary',
            'event_log' => 'Event Log',
        ];
    }

    protected static function navigationSortOffset(): int
    {
        return 3;
    }

    protected function fetchReport(DateRange $range, string $tab, ?string $search): array
    {
        if ($tab === 'event_log') {
            $rows = $this->queries()->getRecentEvents($range, $search, 500)->all();

            return [
                'mode' => 'events',
                'valueHeader' => 'Occurred At',
                'rows' => $rows,
                'total' => count($rows),
            ];
        }

        $rows = $this->formatRankedRows($this->queries()->getEvents($range, 500, null, $search), 'count');

        return [
            'mode' => 'ranked',
            'valueHeader' => 'Count',
            'rows' => $rows,
            'total' => count($rows),
        ];
    }
}
