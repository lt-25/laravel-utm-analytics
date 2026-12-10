<?php

namespace Lt25\UtmAnalytics\Filament\Pages;

use BackedEnum;
use Lt25\UtmAnalytics\Support\DateRange;

class UtmAttributionPage extends AnalyticsReportPage
{
    protected static ?string $slug = 'utm-analytics/utm';

    protected static ?string $navigationLabel = 'UTM Attribution';

    protected static ?string $title = 'UTM Attribution';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    public static function tabs(): array
    {
        return [
            'utm_source' => 'Sources',
            'utm_medium' => 'Mediums',
            'utm_campaign' => 'Campaigns',
        ];
    }

    protected static function navigationSortOffset(): int
    {
        return 1;
    }

    protected function fetchReport(DateRange $range, string $tab, ?string $search): array
    {
        $rows = $this->formatRankedRows(
            $this->queries()->getUtmBreakdown($range, $tab, $search, 500),
            'visitors',
            'percentage',
        );

        return [
            'mode' => 'ranked',
            'valueHeader' => 'Visitors',
            'rows' => $rows,
            'total' => count($rows),
        ];
    }
}
