<?php

namespace Lt25\UtmAnalytics\Filament\Pages;

use BackedEnum;
use Lt25\UtmAnalytics\Support\DateRange;

class AudienceAndTechPage extends AnalyticsReportPage
{
    protected static ?string $slug = 'utm-analytics/audience';

    protected static ?string $navigationLabel = 'Audience & Tech';

    protected static ?string $title = 'Audience & Tech';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-device-phone-mobile';

    public static function tabs(): array
    {
        return [
            'os' => 'OS',
            'browser' => 'Browsers',
            'device' => 'Platforms',
            'screen_resolution' => 'Screens',
            'country' => 'Countries',
            'language' => 'Languages',
        ];
    }

    protected static function navigationSortOffset(): int
    {
        return 4;
    }

    protected function fetchReport(DateRange $range, string $tab, ?string $search): array
    {
        $rows = $this->formatRankedRows(
            $this->queries()->getTechBreakdown($range, $tab, 500, null, $search),
            'visitors',
        );

        return [
            'mode' => 'ranked',
            'valueHeader' => 'Visitors',
            'rows' => $rows,
            'total' => count($rows),
        ];
    }
}
