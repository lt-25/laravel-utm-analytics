<?php

namespace Lt25\UtmAnalytics\Services;

use Lt25\UtmAnalytics\Support\AnalyticsFilter;
use Lt25\UtmAnalytics\Support\DateRange;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Builds CSV exports of the dashboard datasets for a given date range.
 */
class AnalyticsExporter
{
    /** Maximum rows per breakdown dataset. */
    public const ROW_LIMIT = 1000;

    public function __construct(
        protected AnalyticsQueryService $queries,
    ) {}

    /**
     * @return array<string, string> dataset key => human label
     */
    public static function datasets(): array
    {
        return [
            'overview' => 'Overview KPIs',
            'timeseries' => 'Visitors over time',
            'utm_source' => 'UTM sources',
            'utm_medium' => 'UTM mediums',
            'utm_campaign' => 'UTM campaigns',
            'pages' => 'Top pages',
            'entry' => 'Entry pages',
            'exit' => 'Exit pages',
            'hostname' => 'Hostnames',
            'referrers' => 'Referrer domains',
            'channels' => 'Acquisition channels',
            'events' => 'Events & conversion goals',
            'event_log' => 'Event log (recent)',
            'os' => 'Operating systems',
            'browser' => 'Browsers',
            'device' => 'Platforms (device type)',
            'screen_resolution' => 'Screen resolutions',
            'country' => 'Countries',
            'language' => 'Languages',
            'heatmap' => 'Weekday x hour heatmap',
        ];
    }

    /**
     * @return array{headers: list<string>, rows: list<list<string|int|float|null>>}
     */
    public function build(DateRange $range, string $dataset, ?AnalyticsFilter $filter = null): array
    {
        return match ($dataset) {
            'overview' => $this->overview($range, $filter),
            'timeseries' => $this->timeseries($range, $filter),
            'utm_source', 'utm_medium', 'utm_campaign' => $this->utm($range, $dataset, $filter),
            'pages', 'entry', 'exit', 'hostname' => $this->named(
                ['Value', $dataset === 'pages' ? 'Page views' : 'Visitors'],
                $this->queries->getPages($range, $dataset, self::ROW_LIMIT, $filter)->map(fn (array $row): array => [$row['label'], $row['count']])->all(),
            ),
            'referrers' => $this->named(
                ['Referrer', 'Visitors'],
                $this->queries->getReferrers($range, self::ROW_LIMIT, $filter)->map(fn (array $row): array => [$row['label'], $row['visitors']])->all(),
            ),
            'channels' => $this->named(
                ['Channel', 'Visitors'],
                $this->queries->getChannels($range, self::ROW_LIMIT, $filter)->map(fn (array $row): array => [$row['label'], $row['visitors']])->all(),
            ),
            'events' => $this->named(
                ['Event', 'Count'],
                $this->queries->getEvents($range, self::ROW_LIMIT, $filter)->map(fn (array $row): array => [$row['label'], $row['count']])->all(),
            ),
            'event_log' => $this->named(
                ['Event', 'Meta', 'Occurred At'],
                $this->queries->getRecentEvents($range, null, self::ROW_LIMIT, $filter)->map(fn (array $row): array => [
                    $row['name'],
                    $row['meta'] !== null ? json_encode($row['meta'], JSON_UNESCAPED_SLASHES) : '',
                    $row['occurred_at'],
                ])->all(),
            ),
            'os', 'browser', 'device', 'screen_resolution', 'country', 'language' => $this->named(
                ['Value', 'Visitors'],
                $this->queries->getTechBreakdown($range, $dataset, self::ROW_LIMIT, $filter)->map(fn (array $row): array => [$row['label'], $row['visitors']])->all(),
            ),
            'heatmap' => $this->heatmap($range, $filter),
            default => ['headers' => ['Error'], 'rows' => [['Unknown dataset: '.$dataset]]],
        };
    }

    /**
     * Streams the CSV download. Output is UTF-8 with a BOM so Excel opens it correctly.
     */
    public function stream(DateRange $range, string $dataset, ?AnalyticsFilter $filter = null): StreamedResponse
    {
        $data = $this->build($range, $dataset, $filter);

        $filename = sprintf(
            'utm-analytics-%s-%s-to-%s.csv',
            $dataset,
            $range->start->format('Y-m-d'),
            $range->end->format('Y-m-d'),
        );

        return response()->streamDownload(function () use ($data): void {
            $handle = fopen('php://output', 'w');

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $data['headers']);

            foreach ($data['rows'] as $row) {
                fputcsv($handle, array_map([$this, 'sanitizeCell'], $row));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Prevents CSV/formula injection: text cells starting with a formula trigger are prefixed with a quote.
     */
    public function sanitizeCell(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * @return array{headers: list<string>, rows: list<list<string|int|float|null>>}
     */
    protected function overview(DateRange $range, ?AnalyticsFilter $filter = null): array
    {
        $overview = $this->queries->getOverview($range, $filter);

        return [
            'headers' => ['Metric', 'Value', 'Change vs previous period'],
            'rows' => [
                ['Unique Visitors', $overview['unique_visitors'], $overview['unique_visitors_change']],
                ['Page Views', $overview['page_views'], $overview['page_views_change']],
                ['Sessions', $overview['sessions'], $overview['sessions_change']],
                ['Bounce Rate (%)', $overview['bounce_rate'], $overview['bounce_rate_change']],
                ['Avg Session Duration (seconds)', $overview['avg_duration_seconds'], $overview['avg_duration_change']],
            ],
        ];
    }

    /**
     * @return array{headers: list<string>, rows: list<list<string|int|float|null>>}
     */
    protected function timeseries(DateRange $range, ?AnalyticsFilter $filter = null): array
    {
        $series = $this->queries->getTimeSeries($range, $filter);
        $rows = [];

        foreach ($series['labels'] as $index => $label) {
            $rows[] = [$label, $series['visitors'][$index] ?? 0, $series['page_views'][$index] ?? 0];
        }

        return [
            'headers' => ['Period', 'Unique Visitors', 'Page Views'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{headers: list<string>, rows: list<list<string|int|float|null>>}
     */
    protected function utm(DateRange $range, string $dataset, ?AnalyticsFilter $filter = null): array
    {
        $rows = $this->queries->getUtmBreakdown($range, $dataset, null, self::ROW_LIMIT, $filter)
            ->map(fn (array $row): array => [$row['label'], $row['visitors'], $row['percentage']])
            ->all();

        return [
            'headers' => ['Value', 'Visitors', 'Visitors %'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{headers: list<string>, rows: list<list<string|int|float|null>>}
     */
    protected function heatmap(DateRange $range, ?AnalyticsFilter $filter = null): array
    {
        $days = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];
        $grid = $this->queries->getWeekdayHeatmap($range, $filter);
        $rows = [];

        foreach ($days as $dayNumber => $dayName) {
            for ($hour = 0; $hour < 24; $hour++) {
                $rows[] = [$dayName, sprintf('%02d:00', $hour), $grid[$dayNumber][$hour] ?? 0];
            }
        }

        return [
            'headers' => ['Day', 'Hour', 'Unique Visitors'],
            'rows' => $rows,
        ];
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string|int|float|null>>  $rows
     * @return array{headers: list<string>, rows: list<list<string|int|float|null>>}
     */
    protected function named(array $headers, array $rows): array
    {
        return ['headers' => $headers, 'rows' => $rows];
    }
}
