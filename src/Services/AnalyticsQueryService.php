<?php

namespace Lt25\UtmAnalytics\Services;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Lt25\UtmAnalytics\Models\AnalyticsEvent;
use Lt25\UtmAnalytics\Models\AnalyticsPageView;
use Lt25\UtmAnalytics\Models\AnalyticsSession;
use Lt25\UtmAnalytics\Support\AnalyticsFilter;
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
    public function getOverview(DateRange $range, ?AnalyticsFilter $filter = null): array
    {
        return $this->remember('overview', [$range, $filter], function () use ($range, $filter): array {
            $current = $this->computeOverviewMetrics($range, $filter);
            $previous = $this->computeOverviewMetrics($range->previousPeriod(), $filter);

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
        });
    }

    /**
     * Distinct visitors active within the last N minutes.
     */
    public function getActiveVisitors(int $minutes = 30, ?AnalyticsFilter $filter = null): int
    {
        $since = now()->subMinutes(max(1, $minutes));

        $query = AnalyticsSession::query()
            ->where(function (Builder $q) use ($since): void {
                $q->where('ended_at', '>=', $since)
                    ->orWhere(function (Builder $inner) use ($since): void {
                        $inner->whereNull('ended_at')->where('started_at', '>=', $since);
                    });
            });

        $filter?->applyToSessions($query);

        return (int) $query->distinct('visitor_hash')->count('visitor_hash');
    }

    /**
     * Distinct UTM sources and campaigns available in the given range for filter dropdowns.
     *
     * @return array{sources: array<string, string>, campaigns: array<string, string>}
     */
    public function getFilterOptions(DateRange $range): array
    {
        $sources = AnalyticsSession::query()
            ->whereBetween('started_at', [$range->start, $range->end])
            ->whereNotNull('utm_source')
            ->where('utm_source', '!=', '')
            ->distinct()
            ->orderBy('utm_source')
            ->limit(100)
            ->pluck('utm_source', 'utm_source')
            ->all();

        $campaigns = AnalyticsSession::query()
            ->whereBetween('started_at', [$range->start, $range->end])
            ->whereNotNull('utm_campaign')
            ->where('utm_campaign', '!=', '')
            ->distinct()
            ->orderBy('utm_campaign')
            ->limit(100)
            ->pluck('utm_campaign', 'utm_campaign')
            ->all();

        return [
            'sources' => $sources,
            'campaigns' => $campaigns,
        ];
    }

    /**
     * @return array{labels: list<string>, visitors: list<int>, page_views: list<int>}
     */
    public function getTimeSeries(DateRange $range, ?AnalyticsFilter $filter = null): array
    {
        $hourly = $range->isHourly();

        $sessionsQuery = AnalyticsSession::query()
            ->whereBetween('started_at', [$range->start, $range->end]);
        $filter?->applyToSessions($sessionsQuery);
        $sessions = $sessionsQuery->get(['visitor_hash', 'started_at']);

        $pageViewsQuery = AnalyticsPageView::query()
            ->whereBetween('viewed_at', [$range->start, $range->end]);
        $filter?->applyToSessionRelation($pageViewsQuery);
        $pageViews = $pageViewsQuery->get(['viewed_at']);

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
        ?AnalyticsFilter $filter = null,
    ): Collection {
        $allowed = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];
        $column = in_array($dimension, $allowed, true) ? $dimension : 'utm_source';

        $totalQuery = AnalyticsSession::query()
            ->whereBetween('started_at', [$range->start, $range->end]);
        $filter?->applyToSessions($totalQuery);

        $totalVisitors = (int) $totalQuery->distinct('visitor_hash')->count('visitor_hash');

        $query = AnalyticsSession::query()
            ->whereBetween('started_at', [$range->start, $range->end])
            ->select([
                DB::raw("COALESCE(NULLIF({$column}, ''), 'Unknown') as label"),
                DB::raw('COUNT(DISTINCT visitor_hash) as visitors'),
            ])
            ->groupBy('label')
            ->orderByDesc('visitors');

        $filter?->applyToSessions($query);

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
    public function getPages(
        DateRange $range,
        string $type = 'pages',
        int $limit = 10,
        ?AnalyticsFilter $filter = null,
        ?string $search = null,
    ): Collection {
        $needle = ($search !== null && trim($search) !== '') ? strtolower(trim($search)) : null;

        if ($type === 'hostname') {
            $query = AnalyticsSession::query()
                ->whereBetween('started_at', [$range->start, $range->end])
                ->select([
                    DB::raw("COALESCE(NULLIF(hostname, ''), 'Unknown') as label"),
                    DB::raw('COUNT(DISTINCT visitor_hash) as count'),
                ])
                ->groupBy('label')
                ->orderByDesc('count');

            $filter?->applyToSessions($query);

            if ($needle !== null) {
                $query->havingRaw("LOWER(COALESCE(NULLIF(hostname, ''), 'Unknown')) LIKE ?", ["%{$needle}%"]);
            }

            return $query->limit($limit)->get()
                ->map(fn ($row): array => ['label' => (string) $row->label, 'count' => (int) $row->count]);
        }

        if ($type === 'entry') {
            $query = AnalyticsSession::query()
                ->whereBetween('started_at', [$range->start, $range->end])
                ->select(['entry_path as label', DB::raw('COUNT(DISTINCT visitor_hash) as count')])
                ->groupBy('entry_path')
                ->orderByDesc('count');

            $filter?->applyToSessions($query);

            if ($needle !== null) {
                $query->whereRaw('LOWER(entry_path) LIKE ?', ["%{$needle}%"]);
            }

            return $query->limit($limit)->get()
                ->map(fn ($row): array => ['label' => (string) $row->label, 'count' => (int) $row->count]);
        }

        if ($type === 'exit') {
            $query = AnalyticsSession::query()
                ->whereBetween('started_at', [$range->start, $range->end])
                ->whereNotNull('exit_path')
                ->select(['exit_path as label', DB::raw('COUNT(DISTINCT visitor_hash) as count')])
                ->groupBy('exit_path')
                ->orderByDesc('count');

            $filter?->applyToSessions($query);

            if ($needle !== null) {
                $query->whereRaw('LOWER(exit_path) LIKE ?', ["%{$needle}%"]);
            }

            return $query->limit($limit)->get()
                ->map(fn ($row): array => ['label' => (string) $row->label, 'count' => (int) $row->count]);
        }

        $query = AnalyticsPageView::query()
            ->whereBetween('viewed_at', [$range->start, $range->end])
            ->select(['path as label', DB::raw('COUNT(*) as count')])
            ->groupBy('path')
            ->orderByDesc('count');

        $filter?->applyToSessionRelation($query);

        if ($needle !== null) {
            $query->whereRaw('LOWER(path) LIKE ?', ["%{$needle}%"]);
        }

        return $query->limit($limit)->get()
            ->map(fn ($row): array => ['label' => (string) $row->label, 'count' => (int) $row->count]);
    }

    /**
     * @return Collection<int, array{label: string, visitors: int}>
     */
    public function getReferrers(
        DateRange $range,
        int $limit = 10,
        ?AnalyticsFilter $filter = null,
        ?string $search = null,
    ): Collection {
        $query = AnalyticsSession::query()
            ->whereBetween('started_at', [$range->start, $range->end])
            ->select([
                DB::raw("COALESCE(NULLIF(referrer_domain, ''), 'Direct / None') as label"),
                DB::raw('COUNT(DISTINCT visitor_hash) as visitors'),
            ])
            ->groupBy('label')
            ->orderByDesc('visitors');

        $filter?->applyToSessions($query);

        if ($search !== null && trim($search) !== '') {
            $needle = strtolower(trim($search));
            $query->havingRaw("LOWER(COALESCE(NULLIF(referrer_domain, ''), 'Direct / None')) LIKE ?", ["%{$needle}%"]);
        }

        return $query->limit($limit)->get()
            ->map(fn ($row): array => ['label' => (string) $row->label, 'visitors' => (int) $row->visitors]);
    }

    /**
     * @return Collection<int, array{label: string, count: int}>
     */
    public function getEvents(
        DateRange $range,
        int $limit = 10,
        ?AnalyticsFilter $filter = null,
        ?string $search = null,
    ): Collection {
        $query = AnalyticsEvent::query()
            ->whereBetween('occurred_at', [$range->start, $range->end])
            ->select(['name as label', DB::raw('COUNT(*) as count')])
            ->groupBy('name')
            ->orderByDesc('count');

        $filter?->applyToSessionRelation($query);

        if ($search !== null && trim($search) !== '') {
            $needle = strtolower(trim($search));
            $query->whereRaw('LOWER(name) LIKE ?', ["%{$needle}%"]);
        }

        return $query->limit($limit)->get()
            ->map(fn ($row): array => ['label' => (string) $row->label, 'count' => (int) $row->count]);
    }

    /**
     * Individual event log rows for the Events & Goals report page.
     *
     * @return Collection<int, array{name: string, meta: array<string, mixed>|null, occurred_at: string}>
     */
    public function getRecentEvents(
        DateRange $range,
        ?string $search = null,
        int $limit = 100,
        ?AnalyticsFilter $filter = null,
        ?string $metaKey = null,
        ?string $metaValue = null,
    ): Collection {
        $query = AnalyticsEvent::query()
            ->whereBetween('occurred_at', [$range->start, $range->end])
            ->orderByDesc('occurred_at');

        $filter?->applyToSessionRelation($query);

        if ($search !== null && trim($search) !== '') {
            $needle = strtolower(trim($search));
            $query->whereRaw('LOWER(name) LIKE ?', ["%{$needle}%"]);
        }

        $rows = $query->limit($limit)->get(['name', 'meta', 'occurred_at'])
            ->map(fn (AnalyticsEvent $event): array => [
                'name' => (string) $event->name,
                'meta' => is_array($event->meta) ? $event->meta : null,
                'occurred_at' => $event->occurred_at?->format('Y-m-d H:i:s') ?? '',
            ]);

        $key = $metaKey !== null ? trim($metaKey) : '';
        $val = $metaValue !== null ? strtolower(trim($metaValue)) : '';

        if ($key !== '') {
            $rows = $rows->filter(function (array $row) use ($key, $val): bool {
                if (! is_array($row['meta']) || ! array_key_exists($key, $row['meta'])) {
                    return false;
                }

                if ($val === '') {
                    return true;
                }

                return str_contains(strtolower((string) $row['meta'][$key]), $val);
            })->values();
        }

        return $rows;
    }

    /**
     * Breaks down a specific event by one of its JSON metadata keys.
     *
     * @return Collection<int, array{label: string, count: int}>
     */
    public function getEventMetaBreakdown(
        DateRange $range,
        string $eventName,
        string $metaKey,
        int $limit = 15,
        ?AnalyticsFilter $filter = null,
    ): Collection {
        return $this->remember('event_meta', [$range, $eventName, $metaKey, $limit, $filter], function () use ($range, $eventName, $metaKey, $limit, $filter): Collection {
            $query = AnalyticsEvent::query()
                ->whereBetween('occurred_at', [$range->start, $range->end])
                ->where('name', $eventName)
                ->whereNotNull('meta');

            $filter?->applyToSessionRelation($query);

            $counts = [];

            foreach ($query->get(['meta']) as $event) {
                if (! is_array($event->meta) || ! array_key_exists($metaKey, $event->meta)) {
                    continue;
                }

                $value = trim((string) $event->meta[$metaKey]);
                $label = $value !== '' ? $value : 'Unknown';
                $counts[$label] = ($counts[$label] ?? 0) + 1;
            }

            arsort($counts);

            return collect($counts)
                ->take($limit)
                ->map(fn (int $count, string $label): array => ['label' => $label, 'count' => $count])
                ->values();
        });
    }

    /**
     * Generic conversion funnel: progressive unique visitors across path or event steps.
     *
     * @param  list<array{type: string, value: string, label?: string}>  $steps
     * @return list<array{label: string, type: string, value: string, visitors: int, conversion_rate: float, step_rate: float, drop_off: float}>
     */
    public function getFunnel(array $steps, DateRange $range, ?AnalyticsFilter $filter = null): array
    {
        return $this->remember('funnel', [$steps, $range, $filter], function () use ($steps, $range, $filter): array {
            $results = [];
            $eligibleVisitors = null;
            $firstStepVisitors = 0;
            $previousStepVisitors = 0;

            foreach ($steps as $index => $step) {
                $type = ($step['type'] ?? 'path') === 'event' ? 'event' : 'path';
                $value = trim((string) ($step['value'] ?? ''));
                $label = trim((string) ($step['label'] ?? '')) ?: $value;

                if ($value === '') {
                    continue;
                }

                $matchedVisitors = $this->visitorsMatchingStep($type, $value, $range, $filter);

                if ($eligibleVisitors === null) {
                    $eligibleVisitors = $matchedVisitors;
                    $firstStepVisitors = count($eligibleVisitors);
                } else {
                    $eligibleVisitors = array_values(array_intersect($eligibleVisitors, $matchedVisitors));
                }

                $count = count($eligibleVisitors);
                $conversionRate = $firstStepVisitors > 0 ? round(($count / $firstStepVisitors) * 100, 1) : 0.0;
                $stepRate = $index === 0
                    ? ($count > 0 ? 100.0 : 0.0)
                    : ($previousStepVisitors > 0 ? round(($count / $previousStepVisitors) * 100, 1) : 0.0);
                $dropOff = $index === 0 ? 0.0 : round(max(0.0, 100.0 - $stepRate), 1);

                $results[] = [
                    'label' => $label,
                    'type' => $type,
                    'value' => $value,
                    'visitors' => $count,
                    'conversion_rate' => $conversionRate,
                    'step_rate' => $stepRate,
                    'drop_off' => $dropOff,
                ];

                $previousStepVisitors = $count;
            }

            return $results;
        });
    }

    /**
     * Conversion attribution: conversions & conversion rate per UTM dimension for any event.
     *
     * @return Collection<int, array{label: string, visitors: int, conversions: int, conversion_rate: float}>
     */
    public function getConversionAttribution(
        DateRange $range,
        string $eventName,
        string $dimension = 'utm_source',
        int $limit = 15,
        ?AnalyticsFilter $filter = null,
    ): Collection {
        return $this->remember('conversion_attribution', [$range, $eventName, $dimension, $limit, $filter], function () use ($range, $eventName, $dimension, $limit, $filter): Collection {
            $allowed = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];
            $column = in_array($dimension, $allowed, true) ? $dimension : 'utm_source';

            $sessionsTable = (new AnalyticsSession)->getTable();
            $eventsTable = (new AnalyticsEvent)->getTable();

            $visitorsQuery = AnalyticsSession::query()
                ->whereBetween('started_at', [$range->start, $range->end])
                ->select([
                    DB::raw("COALESCE(NULLIF({$column}, ''), 'Unknown') as label"),
                    DB::raw('COUNT(DISTINCT visitor_hash) as visitors'),
                ])
                ->groupBy('label');
            $filter?->applyToSessions($visitorsQuery);

            $visitorsByLabel = $visitorsQuery->get()
                ->mapWithKeys(fn ($row): array => [(string) $row->label => (int) $row->visitors]);

            $conversionsQuery = AnalyticsEvent::query()
                ->join($sessionsTable, "{$eventsTable}.session_id", '=', "{$sessionsTable}.id")
                ->whereBetween("{$eventsTable}.occurred_at", [$range->start, $range->end])
                ->where("{$eventsTable}.name", $eventName)
                ->select([
                    DB::raw("COALESCE(NULLIF({$sessionsTable}.{$column}, ''), 'Unknown') as label"),
                    DB::raw("COUNT(DISTINCT {$sessionsTable}.visitor_hash) as conversions"),
                ])
                ->groupBy('label')
                ->orderByDesc('conversions')
                ->limit($limit);

            if ($filter !== null && ! $filter->isEmpty()) {
                if ($filter->utmSource !== null) {
                    $conversionsQuery->where("{$sessionsTable}.utm_source", $filter->utmSource);
                }
                if ($filter->utmMedium !== null) {
                    $conversionsQuery->where("{$sessionsTable}.utm_medium", $filter->utmMedium);
                }
                if ($filter->utmCampaign !== null) {
                    $conversionsQuery->where("{$sessionsTable}.utm_campaign", $filter->utmCampaign);
                }
            }

            return $conversionsQuery->get()->map(function ($row) use ($visitorsByLabel): array {
                $label = (string) $row->label;
                $conversions = (int) $row->conversions;
                $visitors = (int) ($visitorsByLabel[$label] ?? $conversions);
                $rate = $visitors > 0 ? round(($conversions / $visitors) * 100, 1) : 0.0;

                return [
                    'label' => $label,
                    'visitors' => $visitors,
                    'conversions' => $conversions,
                    'conversion_rate' => $rate,
                ];
            });
        });
    }

    /**
     * Acquisition channels (Paid, Email, Social, Organic Search, Referral, Campaign, Direct).
     *
     * @return Collection<int, array{label: string, visitors: int}>
     */
    public function getChannels(
        DateRange $range,
        int $limit = 10,
        ?AnalyticsFilter $filter = null,
        ?string $search = null,
    ): Collection {
        [$channelSql, $bindings] = ChannelClassifier::sql();

        $query = AnalyticsSession::query()
            ->whereBetween('started_at', [$range->start, $range->end])
            ->selectRaw("({$channelSql}) as label, COUNT(DISTINCT visitor_hash) as visitors", $bindings)
            ->groupBy('label')
            ->orderByDesc('visitors');

        $filter?->applyToSessions($query);

        $rows = $query->limit($limit)->get()
            ->map(fn ($row): array => ['label' => (string) $row->label, 'visitors' => (int) $row->visitors]);

        if ($search !== null && trim($search) !== '') {
            $needle = strtolower(trim($search));
            $rows = $rows->filter(fn (array $row): bool => str_contains(strtolower($row['label']), $needle))->values();
        }

        return $rows;
    }

    /**
     * @return Collection<int, array{label: string, visitors: int}>
     */
    public function getTechBreakdown(
        DateRange $range,
        string $dimension = 'os',
        int $limit = 10,
        ?AnalyticsFilter $filter = null,
        ?string $search = null,
    ): Collection {
        $allowed = ['os', 'browser', 'device', 'country', 'screen_resolution', 'language'];
        $column = in_array($dimension, $allowed, true) ? $dimension : 'os';

        $query = AnalyticsSession::query()
            ->whereBetween('started_at', [$range->start, $range->end])
            ->select([
                DB::raw("COALESCE(NULLIF({$column}, ''), 'Unknown') as label"),
                DB::raw('COUNT(DISTINCT visitor_hash) as visitors'),
            ])
            ->groupBy('label')
            ->orderByDesc('visitors');

        $filter?->applyToSessions($query);

        if ($search !== null && trim($search) !== '') {
            $needle = strtolower(trim($search));
            $query->havingRaw("LOWER(COALESCE(NULLIF({$column}, ''), 'Unknown')) LIKE ?", ["%{$needle}%"]);
        }

        return $query->limit($limit)->get()
            ->map(fn ($row): array => ['label' => (string) $row->label, 'visitors' => (int) $row->visitors]);
    }

    /**
     * @return array<int, array<int, int>>
     */
    public function getWeekdayHeatmap(DateRange $range, ?AnalyticsFilter $filter = null): array
    {
        $grid = [];

        for ($day = 1; $day <= 7; $day++) {
            for ($hour = 0; $hour < 24; $hour++) {
                $grid[$day][$hour] = 0;
            }
        }

        $query = AnalyticsSession::query()
            ->whereBetween('started_at', [$range->start, $range->end]);
        $filter?->applyToSessions($query);

        $sessions = $query->get(['started_at', 'visitor_hash']);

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
    protected function computeOverviewMetrics(DateRange $range, ?AnalyticsFilter $filter = null): array
    {
        $sessionsQuery = AnalyticsSession::query()
            ->whereBetween('started_at', [$range->start, $range->end]);
        $filter?->applyToSessions($sessionsQuery);

        $totalSessions = (clone $sessionsQuery)->count();
        $uniqueVisitors = (clone $sessionsQuery)->distinct('visitor_hash')->count('visitor_hash');
        $bouncedSessions = (clone $sessionsQuery)->where('page_views_count', '<=', 1)->count();
        $avgDuration = (int) round((float) ((clone $sessionsQuery)->avg('duration_seconds') ?? 0));

        $pageViewsQuery = AnalyticsPageView::query()
            ->whereBetween('viewed_at', [$range->start, $range->end]);
        $filter?->applyToSessionRelation($pageViewsQuery);
        $pageViews = $pageViewsQuery->count();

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

    /**
     * @return list<string>
     */
    protected function visitorsMatchingStep(string $type, string $value, DateRange $range, ?AnalyticsFilter $filter): array
    {
        $sessionsTable = (new AnalyticsSession)->getTable();

        if ($type === 'event') {
            $eventsTable = (new AnalyticsEvent)->getTable();
            $query = AnalyticsEvent::query()
                ->join($sessionsTable, "{$eventsTable}.session_id", '=', "{$sessionsTable}.id")
                ->whereBetween("{$eventsTable}.occurred_at", [$range->start, $range->end])
                // Exact event names are case-insensitive so "Jobs_Applied" still matches "jobs_applied".
                ->whereRaw("LOWER({$eventsTable}.name) = ?", [strtolower($value)]);

            $this->applyJoinedSessionFilter($query, $sessionsTable, $filter);

            return $query->distinct()->pluck("{$sessionsTable}.visitor_hash")->all();
        }

        $pageViewsTable = (new AnalyticsPageView)->getTable();
        $query = AnalyticsPageView::query()
            ->join($sessionsTable, "{$pageViewsTable}.session_id", '=', "{$sessionsTable}.id")
            ->whereBetween("{$pageViewsTable}.viewed_at", [$range->start, $range->end])
            ->where("{$pageViewsTable}.path", $value);

        $this->applyJoinedSessionFilter($query, $sessionsTable, $filter);

        return $query->distinct()->pluck("{$sessionsTable}.visitor_hash")->all();
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     */
    protected function applyJoinedSessionFilter(Builder $query, string $sessionsTable, ?AnalyticsFilter $filter): void
    {
        if ($filter === null || $filter->isEmpty()) {
            return;
        }

        if ($filter->utmSource !== null) {
            $query->where("{$sessionsTable}.utm_source", $filter->utmSource);
        }

        if ($filter->utmMedium !== null) {
            $query->where("{$sessionsTable}.utm_medium", $filter->utmMedium);
        }

        if ($filter->utmCampaign !== null) {
            $query->where("{$sessionsTable}.utm_campaign", $filter->utmCampaign);
        }
    }

    /**
     * @template T
     *
     * @param  array<int, mixed>  $parts
     * @param  Closure(): T  $callback
     * @return T
     */
    protected function remember(string $name, array $parts, Closure $callback): mixed
    {
        $ttl = (int) config('utm-analytics.cache_ttl', 60);

        if ($ttl <= 0) {
            return $callback();
        }

        $key = 'utm_analytics:'.$name.':'.md5(serialize($parts));

        return Cache::remember($key, $ttl, $callback);
    }
}
