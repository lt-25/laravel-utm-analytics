<?php

namespace Lt25\UtmAnalytics\Facades;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;
use Lt25\UtmAnalytics\Models\AnalyticsEvent;
use Lt25\UtmAnalytics\Support\AnalyticsFilter;
use Lt25\UtmAnalytics\Support\DateRange;
use Lt25\UtmAnalytics\UtmAnalyticsManager;

/**
 * @method static AnalyticsEvent|null trackEvent(string $name, array<string, mixed> $meta = [], ?string $sessionKey = null)
 * @method static array<string, mixed> getOverview(DateRange|string $range = 'past_7_days', ?AnalyticsFilter $filter = null)
 * @method static int getActiveVisitors(int $minutes = 30, ?AnalyticsFilter $filter = null)
 * @method static array{labels: list<string>, visitors: list<int>, page_views: list<int>} getTimeSeries(DateRange|string $range = 'past_7_days', ?AnalyticsFilter $filter = null)
 * @method static Collection<int, array{label: string, visitors: int, percentage: float}> getUtmBreakdown(DateRange|string $range = 'past_7_days', string $dimension = 'utm_source', ?string $search = null, int $limit = 15, ?AnalyticsFilter $filter = null)
 * @method static Collection<int, array{label: string, count: int}> getPages(DateRange|string $range = 'past_7_days', string $type = 'pages', int $limit = 10, ?AnalyticsFilter $filter = null)
 * @method static Collection<int, array{label: string, visitors: int}> getReferrers(DateRange|string $range = 'past_7_days', int $limit = 10, ?AnalyticsFilter $filter = null)
 * @method static Collection<int, array{label: string, visitors: int}> getChannels(DateRange|string $range = 'past_7_days', int $limit = 10, ?AnalyticsFilter $filter = null)
 * @method static Collection<int, array{label: string, count: int}> getEvents(DateRange|string $range = 'past_7_days', int $limit = 10, ?AnalyticsFilter $filter = null)
 * @method static Collection<int, array{label: string, visitors: int}> getTechBreakdown(DateRange|string $range = 'past_7_days', string $dimension = 'os', int $limit = 10, ?AnalyticsFilter $filter = null)
 * @method static array<int, array<int, int>> getWeekdayHeatmap(DateRange|string $range = 'past_7_days', ?AnalyticsFilter $filter = null)
 * @method static string buildUrl(string $baseUrl, array<string, string|null> $utm = [], array<string, string|null> $customParams = [])
 * @method static list<array{label: string, type: string, value: string, visitors: int, conversion_rate: float, step_rate: float, drop_off: float}> getFunnel(array<int, array{type: string, value: string, label?: string}> $steps, DateRange|string $range = 'past_7_days', ?AnalyticsFilter $filter = null)
 * @method static Collection<int, array{label: string, visitors: int, conversions: int, conversion_rate: float}> getConversionAttribution(DateRange|string $range = 'past_7_days', string $eventName = '', string $dimension = 'utm_source', int $limit = 15, ?AnalyticsFilter $filter = null)
 * @method static Collection<int, array{label: string, count: int}> getEventMetaBreakdown(DateRange|string $range = 'past_7_days', string $eventName = '', string $metaKey = '', int $limit = 15, ?AnalyticsFilter $filter = null)
 *
 * @see UtmAnalyticsManager
 */
class UtmAnalytics extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return UtmAnalyticsManager::class;
    }
}
