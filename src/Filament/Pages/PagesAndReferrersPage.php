<?php

namespace Lt25\UtmAnalytics\Filament\Pages;

use BackedEnum;
use Lt25\UtmAnalytics\Support\DateRange;

class PagesAndReferrersPage extends AnalyticsReportPage
{
    protected static ?string $slug = 'utm-analytics/pages';

    protected static ?string $navigationLabel = 'Pages & Referrers';

    protected static ?string $title = 'Pages & Referrers';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    public static function tabs(): array
    {
        return [
            'pages' => 'Top Pages',
            'entry' => 'Entry',
            'exit' => 'Exit',
            'hostname' => 'Hostnames',
            'referrers' => 'Referrers',
            'channels' => 'Channels',
        ];
    }

    protected static function navigationSortOffset(): int
    {
        return 2;
    }

    protected function fetchReport(DateRange $range, string $tab, ?string $search): array
    {
        if ($tab === 'referrers') {
            $rows = $this->formatRankedRows($this->queries()->getReferrers($range, 500, null, $search), 'visitors');
            $header = 'Visitors';
        } elseif ($tab === 'channels') {
            $rows = $this->formatRankedRows($this->queries()->getChannels($range, 500, null, $search), 'visitors');
            $header = 'Visitors';
        } else {
            $rows = $this->formatRankedRows($this->queries()->getPages($range, $tab, 500, null, $search), 'count');
            $header = $tab === 'pages' ? 'Page Views' : 'Visitors';
        }

        return [
            'mode' => 'ranked',
            'valueHeader' => $header,
            'rows' => $rows,
            'total' => count($rows),
        ];
    }
}
