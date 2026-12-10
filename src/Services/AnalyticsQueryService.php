<?php

namespace Lt25\UtmAnalytics\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Lt25\UtmAnalytics\Models\AnalyticsEvent;
use Lt25\UtmAnalytics\Models\AnalyticsPageView;
use Lt25\UtmAnalytics\Models\AnalyticsSession;
use Lt25\UtmAnalytics\Support\ChannelClassifier;
use Lt25\UtmAnalytics\Support\DateRange;

class AnalyticsQueryService
{
    /**
     * @return array{
     *     unique_visitors: int,
     *     unique_visitors_change: float,
     *     page_views: int,
     *     page_views_change: float,
     *     sessions: int,
     *     sessions_change: float,
     *     bounce_rate: float,
     *     bounce_rate_change: float,
     *     avg_duration_seconds: int,
     *     avg_duration_change: float
     * }
     */
    public function getOverview(DateRange $range): array
    {
        $current = $this->computeOverviewMetrics($range);
        $previous = $this->computeOverviewMetrics($range->previousPeriod());

        return [
            'unique_visitors' => $current['unique_visitors'],
            'unique_visitors_change' => $this->percentChange($current['unique_visitors'], $previous['unique_visitors']),
            'page_views' => $current['page_views'],
            'page_views_change' => $this->percentChange($current['page_views'], $previous['page_views']),
            'sessions' => $current['sessions'],
            'sessions_change' => $this->percentChange($current['sessions'], $previous['sessions']),
            'bounce_rate' => $current['bounce_rate'],
            'bounce_rate_change' => round($current['bounce_rate'] - $previous['bounce_rate'], 1),
            'avg_duration_seconds' => $current['avg_duration_seconds'],
            'avg_duration_change' => $this->percentChange($current['avg_duration_seconds'], $previous['avg_duration_seconds']),
        ];
    }

    /**
     * @return array{labels: list<string>, visitors: list<int>, page_views: list<int>}
     */
    public function getTimeSeries(DateRange $range): array
    {
        $hourly = $range->isHourly();

        $sessions = AnalyticsSession::query()
            ->whereBetween('started_at', [$range->start, $range->end])
            ->get(['visitor_hash', 'started_at']);

        $pageViews = AnalyticsPageView::query()
            ->whereBetween('viewed_at', [$range->start, $range->end])
            ->get(['viewed_at']);

        $labels = [];
        $buckets = [];
        $cursor = $hourly ? $range->start->startOfHour() : $range->start->startOfDay();
        $end = $hourly ? $range->end->endOfHour() : $range->end->endOfDay();

        while ($cursor <= $end) {
            $key = $hourly ? $cursor->format('Y-m-d H') : $cursor->format('Y-m-d');
            $labels[$key] = $hourly ? $cursor->format('h:00 A') : $cursor->format('M d');
            $buckets[$key] = ['visitors' => [], 'page_views' => 0];
            $cursor = $hourly ? $cursor->addHour() : $cursor->addDay();
        }

        foreach ($sessions as $session) {
            $key = $hourly
                ? $session->started_at->format('Y-m-d H')
                : $session->started_at->format('Y-m-d');

            if (isset($buckets[$key])) {
                $buckets[$key]['visitors'][$session->visitor_hash] = true;
            }
        }

        foreach ($pageViews as $view) {
            $key = $hourly
                ? $view->viewed_at->format('Y-m-d H')
                : $view->viewed_at->format('Y-m-d');

            if (isset($buckets[$key])) {
                $buckets[$key]['page_views']++;
            }
        }

        $visitorCounts = [];
        $pageViewCounts = [];

        foreach ($buckets as $bucket) {
            $visitorCounts[] = count($bucket['visitors']);
            $pageViewCounts[] = $bucket['page_views'];
        }

        return [
            'labels' => array_values($labels),
            'visitors' => $visitorCounts,
            'page_views' => $pageViewCounts,
        ];
    }

    /**
     * @return Collection<int, array{label: string, visitors: int, percentage: float}>
     */
    public function getUtmBreakdown(
        DateRange $range,
        string $dimension = 'utm_source',
        ?string $search = null,
        int $limit = 15,
    ): Collection {
        $allowed = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];
        $column = in_array($dimension, $allowed, true) ? $dimension : 'utm_source';

        $totalVisitors = (int) AnalyticsSession::query()
            ->whereBetween('started_at', [$range->start, $range->end])
            ->distinct('visitor_hash')
            ->count('visitor_hash');

        $query = AnalyticsSession::query()
            ->whereBetween('started_at', [$range->start, $range->end])
            ->select([
                DB::raw("COALESCE(NULLIF({$column}, ''), 'Unknown') as label"),
                DB::raw('COUNT(DISTINCT visitor_hash) as visitors'),
            ])
            ->groupBy('label')
            ->orderByDesc('visitors');

        if ($search !== null && trim($search) !== '') {
            $needle = strtolower(trim($search));
            $query->havingRaw("LOWER(COALESCE(NULLIF({$column}, ''), 'Unknown')) LIKE ?", ["%{$needle}%"]);
        }

        return $query->limit($limit)->get()->map(function ($row) use ($totalVisitors): array {
            $visitors = (int) $row->visitors;

            return [
                'label' => (string) $row->label,
                'visitors' => $visitors,
                'percentage' => $totalVisitors > 0 ? round(($visitors / $totalVisitors) * 100, 1) : 0.0,
            ];
        });
    }

    /**
     * @return Collection<int, array{label: string, count: int}>
     */
    public function getPages(DateRange $range, string $type = 'pages', int $limit = 10): Collection
    {
        if ($type === 'hostname') {
            return AnalyticsSession::query()
                ->whereBetween('started_at', [$range->start, $range->end])
                ->select([
                    DB::raw("COALESCE(NULLIF(hostname, ''), 'Unknown') as label"),
                    DB::raw('COUNT(DISTINCT visitor_hash) as count'),
                ])
                ->groupBy('label')
                ->orderByDesc('count')
                ->limit($limit)
                ->get()
                ->map(fn ($row): array => ['label' => (string) $row->label, 'count' => (int) $row->count]);
        }

        if ($type === 'entry') {
            return AnalyticsSession::query()
                ->whereBetween('started_at', [$range->start, $range->end])
                ->select(['entry_path as label', DB::raw('COUNT(DISTINCT visitor_hash) as count')])
                ->groupBy('entry_path')
                ->orderByDesc('count')
                ->limit($limit)
                ->get()
                ->map(fn ($row): array => ['label' => (string) $row->label, 'count' => (int) $row->count]);
        }

        if ($type === 'exit') {
            return AnalyticsSession::query()
                ->whereBetween('started_at', [$range->start, $range->end])
                ->whereNotNull('exit_path')
                ->select(['exit_path as label', DB::raw('COUNT(DISTINCT visitor_hash) as count')])
                ->groupBy('exit_path')
                ->orderByDesc('count')
                ->limit($limit)
                ->get()
                ->map(fn ($row): array => ['label' => (string) $row->label, 'count' => (int) $row->count]);
        }

        return AnalyticsPageView::query()
            ->whereBetween('viewed_at', [$range->start, $range->end])
            ->select(['path as label', DB::raw('COUNT(*) as count')])
            ->groupBy('path')
            ->orderByDesc('count')
            ->limit($limit)
            ->get()
            ->map(fn ($row): array => ['label' => (string) $row->label, 'count' => (int) $row->count]);
    }

    /**
     * @return Collection<int, array{label: string, visitors: int}>
     */
    public function getReferrers(DateRange $range, int $limit = 10): Collection
    {
        return AnalyticsSession::query()
            ->whereBetween('started_at', [$range->start, $range->end])
            ->select([
                DB::raw("COALESCE(NULLIF(referrer_domain, ''), 'Direct / None') as label"),
                DB::raw('COUNT(DISTINCT visitor_hash) as visitors'),
            ])
            ->groupBy('label')
            ->orderByDesc('visitors')
            ->limit($limit)
            ->get()
            ->map(fn ($row): array => ['label' => (string) $row->label, 'visitors' => (int) $row->visitors]);
    }

    /**
     * @return Collection<int, array{label: string, count: int}>
     */
    public function getEvents(DateRange $range, int $limit = 10): Collection
    {
        return AnalyticsEvent::query()
            ->whereBetween('occurred_at', [$range->start, $range->end])
            ->select(['name as label', DB::raw('COUNT(*) as count')])
            ->groupBy('name')
            ->orderByDesc('count')
            ->limit($limit)
            ->get()
            ->map(fn ($row): array => ['label' => (string) $row->label, 'count' => (int) $row->count]);
    }

    /**
     * Acquisition channels (Paid, Email, Social, Organic Search, Referral, Campaign, Direct).
     *
     * @return Collection<int, array{label: string, visitors: int}>
     */
    public function getChannels(DateRange $range, int $limit = 10): Collection
    {
        [$channelSql, $bindings] = ChannelClassifier::sql();

        return AnalyticsSession::query()
            ->whereBetween('started_at', [$range->start, $range->end])
            ->selectRaw("({$channelSql}) as label, COUNT(DISTINCT visitor_hash) as visitors", $bindings)
            ->groupBy('label')
            ->orderByDesc('visitors')
            ->limit($limit)
            ->get()
            ->map(fn ($row): array => ['label' => (string) $row->label, 'visitors' => (int) $row->visitors]);
    }

    /**
     * @return Collection<int, array{label: string, visitors: int}>
     */
    public function getTechBreakdown(DateRange $range, string $dimension = 'os', int $limit = 10): Collection
    {
        $allowed = ['os', 'browser', 'device', 'country', 'screen_resolution', 'language'];
        $column = in_array($dimension, $allowed, true) ? $dimension : 'os';

        return AnalyticsSession::query()
            ->whereBetween('started_at', [$range->start, $range->end])
            ->select([
                DB::raw("COALESCE(NULLIF({$column}, ''), 'Unknown') as label"),
                DB::raw('COUNT(DISTINCT visitor_hash) as visitors'),
            ])
            ->groupBy('label')
            ->orderByDesc('visitors')
            ->limit($limit)
            ->get()
            ->map(fn ($row): array => ['label' => (string) $row->label, 'visitors' => (int) $row->visitors]);
    }

    /**
     * @return array<int, array<int, int>>
     */
    public function getWeekdayHeatmap(DateRange $range): array
    {
        $grid = [];

        for ($day = 1; $day <= 7; $day++) {
            for ($hour = 0; $hour < 24; $hour++) {
                $grid[$day][$hour] = 0;
            }
        }

        $sessions = AnalyticsSession::query()
            ->whereBetween('started_at', [$range->start, $range->end])
            ->get(['started_at', 'visitor_hash']);

        $seen = [];

        foreach ($sessions as $session) {
            $day = $session->started_at->dayOfWeekIso; // 1 = Mon ... 7 = Sun
            $hour = (int) $session->started_at->format('G');
            $seen[$day][$hour][$session->visitor_hash] = true;
        }

        foreach ($seen as $day => $hours) {
            foreach ($hours as $hour => $visitors) {
                $grid[$day][$hour] = count($visitors);
            }
        }

        return $grid;
    }

    /**
     * @return array{unique_visitors: int, page_views: int, sessions: int, bounce_rate: float, avg_duration_seconds: int}
     */
    protected function computeOverviewMetrics(DateRange $range): array
    {
        $sessionsQuery = AnalyticsSession::query()
            ->whereBetween('started_at', [$range->start, $range->end]);

        $totalSessions = (clone $sessionsQuery)->count();
        $uniqueVisitors = (clone $sessionsQuery)->distinct('visitor_hash')->count('visitor_hash');
        $bouncedSessions = (clone $sessionsQuery)->where('page_views_count', '<=', 1)->count();
        $avgDuration = (int) round((float) ((clone $sessionsQuery)->avg('duration_seconds') ?? 0));

        $pageViews = AnalyticsPageView::query()
            ->whereBetween('viewed_at', [$range->start, $range->end])
            ->count();

        $bounceRate = $totalSessions > 0
            ? round(($bouncedSessions / $totalSessions) * 100, 1)
            : 0.0;

        return [
            'unique_visitors' => (int) $uniqueVisitors,
            'page_views' => (int) $pageViews,
            'sessions' => (int) $totalSessions,
            'bounce_rate' => $bounceRate,
            'avg_duration_seconds' => $avgDuration,
        ];
    }

    protected function percentChange(int|float $current, int|float $previous): float
    {
        if ($previous <= 0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
