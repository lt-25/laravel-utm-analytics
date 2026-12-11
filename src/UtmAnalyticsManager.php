<?php

namespace Lt25\UtmAnalytics;

use Illuminate\Support\Collection;
use Lt25\UtmAnalytics\Models\AnalyticsEvent;
use Lt25\UtmAnalytics\Models\AnalyticsSession;
use Lt25\UtmAnalytics\Services\AnalyticsQueryService;
use Lt25\UtmAnalytics\Support\AnalyticsFilter;
use Lt25\UtmAnalytics\Support\DateRange;

class UtmAnalyticsManager
{
    public function __construct(
        protected AnalyticsQueryService $queryService,
    ) {}

    /**
     * Record a custom conversion or interaction event tied to the current visitor session.
     *
     * @param  array<string, mixed>  $meta
     */
    public function trackEvent(string $name, array $meta = [], ?string $sessionKey = null): ?AnalyticsEvent
    {
        if (! config('utm-analytics.enabled', true)) {
            return null;
        }

        $cookieName = (string) config('utm-analytics.cookie_name', 'utm_analytics_sid');
        $resolvedKey = $sessionKey ?? (request()?->cookie($cookieName));

        $session = is_string($resolvedKey) && $resolvedKey !== ''
            ? AnalyticsSession::query()->where('session_key', $resolvedKey)->first()
            : null;

        return AnalyticsEvent::query()->create([
            'session_id' => $session?->id,
            'name' => mb_substr(trim($name), 0, 120),
            'meta' => $meta !== [] ? $meta : null,
            'occurred_at' => now(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getOverview(DateRange|string $range = 'past_7_days', ?AnalyticsFilter $filter = null): array
    {
        return $this->queryService->getOverview($this->resolveRange($range), $filter);
    }

    public function getActiveVisitors(int $minutes = 30, ?AnalyticsFilter $filter = null): int
    {
        return $this->queryService->getActiveVisitors($minutes, $filter);
    }

    /**
     * @return array{labels: list<string>, visitors: list<int>, page_views: list<int>}
     */
    public function getTimeSeries(DateRange|string $range = 'past_7_days', ?AnalyticsFilter $filter = null): array
    {
        return $this->queryService->getTimeSeries($this->resolveRange($range), $filter);
    }

    /**
     * @return Collection<int, array{label: string, visitors: int, percentage: float}>
     */
    public function getUtmBreakdown(
        DateRange|string $range = 'past_7_days',
        string $dimension = 'utm_source',
        ?string $search = null,
        int $limit = 15,
        ?AnalyticsFilter $filter = null,
    ): Collection {
        return $this->queryService->getUtmBreakdown($this->resolveRange($range), $dimension, $search, $limit, $filter);
    }

    /**
     * @return Collection<int, array{label: string, count: int}>
     */
    public function getPages(
        DateRange|string $range = 'past_7_days',
        string $type = 'pages',
        int $limit = 10,
        ?AnalyticsFilter $filter = null,
    ): Collection {
        return $this->queryService->getPages($this->resolveRange($range), $type, $limit, $filter);
    }

    /**
     * @return Collection<int, array{label: string, visitors: int}>
     */
    public function getReferrers(
        DateRange|string $range = 'past_7_days',
        int $limit = 10,
        ?AnalyticsFilter $filter = null,
    ): Collection {
        return $this->queryService->getReferrers($this->resolveRange($range), $limit, $filter);
    }

    /**
     * @return Collection<int, array{label: string, visitors: int}>
     */
    public function getChannels(
        DateRange|string $range = 'past_7_days',
        int $limit = 10,
        ?AnalyticsFilter $filter = null,
    ): Collection {
        return $this->queryService->getChannels($this->resolveRange($range), $limit, $filter);
    }

    /**
     * @return Collection<int, array{label: string, count: int}>
     */
    public function getEvents(
        DateRange|string $range = 'past_7_days',
        int $limit = 10,
        ?AnalyticsFilter $filter = null,
    ): Collection {
        return $this->queryService->getEvents($this->resolveRange($range), $limit, $filter);
    }

    /**
     * @return Collection<int, array{label: string, visitors: int}>
     */
    public function getTechBreakdown(
        DateRange|string $range = 'past_7_days',
        string $dimension = 'os',
        int $limit = 10,
        ?AnalyticsFilter $filter = null,
    ): Collection {
        return $this->queryService->getTechBreakdown($this->resolveRange($range), $dimension, $limit, $filter);
    }

    /**
     * @return array<int, array<int, int>>
     */
    public function getWeekdayHeatmap(DateRange|string $range = 'past_7_days', ?AnalyticsFilter $filter = null): array
    {
        return $this->queryService->getWeekdayHeatmap($this->resolveRange($range), $filter);
    }

    /**
     * Builds a URL with standard UTM parameters and optional custom query parameters.
     *
     * @param  array<string, string|null>  $utm
     * @param  array<string, string|null>  $customParams
     */
    public function buildUrl(string $baseUrl, array $utm = [], array $customParams = []): string
    {
        $baseUrl = trim($baseUrl);

        if ($baseUrl === '') {
            return '';
        }

        $parts = parse_url($baseUrl) ?: [];
        $existingQuery = [];

        if (! empty($parts['query'])) {
            parse_str($parts['query'], $existingQuery);
        }

        $params = $existingQuery;

        foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'] as $key) {
            $value = isset($utm[$key]) ? trim((string) $utm[$key]) : '';

            if ($value !== '') {
                $params[$key] = $value;
            }
        }

        foreach ($customParams as $key => $value) {
            $cleanKey = trim((string) $key);
            $cleanValue = trim((string) $value);

            if ($cleanKey !== '' && $cleanValue !== '') {
                $params[$cleanKey] = $cleanValue;
            }
        }

        $cleanBase = explode('?', explode('#', $baseUrl)[0])[0];
        $fragment = isset($parts['fragment']) && $parts['fragment'] !== '' ? '#'.$parts['fragment'] : '';

        if ($params === []) {
            return $cleanBase.$fragment;
        }

        return $cleanBase.'?'.http_build_query($params).$fragment;
    }

    /**
     * @param  list<array{type: string, value: string, label?: string}>  $steps
     * @return list<array{label: string, type: string, value: string, visitors: int, conversion_rate: float, step_rate: float, drop_off: float}>
     */
    public function getFunnel(array $steps, DateRange|string $range = 'past_7_days', ?AnalyticsFilter $filter = null): array
    {
        return $this->queryService->getFunnel($steps, $this->resolveRange($range), $filter);
    }

    /**
     * @return Collection<int, array{label: string, visitors: int, conversions: int, conversion_rate: float}>
     */
    public function getConversionAttribution(
        DateRange|string $range = 'past_7_days',
        string $eventName = '',
        string $dimension = 'utm_source',
        int $limit = 15,
        ?AnalyticsFilter $filter = null,
    ): Collection {
        return $this->queryService->getConversionAttribution($this->resolveRange($range), $eventName, $dimension, $limit, $filter);
    }

    /**
     * @return Collection<int, array{label: string, count: int}>
     */
    public function getEventMetaBreakdown(
        DateRange|string $range = 'past_7_days',
        string $eventName = '',
        string $metaKey = '',
        int $limit = 15,
        ?AnalyticsFilter $filter = null,
    ): Collection {
        return $this->queryService->getEventMetaBreakdown($this->resolveRange($range), $eventName, $metaKey, $limit, $filter);
    }

    protected function resolveRange(DateRange|string $range): DateRange
    {
        return $range instanceof DateRange ? $range : DateRange::fromPreset($range);
    }
}
