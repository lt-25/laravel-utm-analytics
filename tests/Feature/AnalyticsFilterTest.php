<?php

use Lt25\UtmAnalytics\Facades\UtmAnalytics;
use Lt25\UtmAnalytics\Services\AnalyticsQueryService;
use Lt25\UtmAnalytics\Support\AnalyticsFilter;
use Lt25\UtmAnalytics\Support\DateRange;

it('filters sessions by an exact UTM source', function (): void {
    makeAnalyticsSession('exact', ['utm_source' => 'google']);
    makeAnalyticsSession('other', ['utm_source' => 'instagram']);

    $filter = AnalyticsFilter::fromArray(['utm_source' => 'google']);
    $rows = UtmAnalytics::getUtmBreakdown('today', 'utm_source', null, 15, $filter);

    expect($rows)->toHaveCount(1)
        ->and($rows->first()['label'])->toBe('google');
});

it('filters blank UTM values via the Unknown sentinel', function (): void {
    makeAnalyticsSession('blank', ['utm_source' => null]);
    makeAnalyticsSession('empty', ['utm_source' => '']);
    makeAnalyticsSession('named', ['utm_source' => 'google']);

    $filter = AnalyticsFilter::fromArray(['utm_source' => AnalyticsFilter::UNKNOWN]);
    $rows = UtmAnalytics::getUtmBreakdown('today', 'utm_source', null, 15, $filter);

    expect($rows)->toHaveCount(1)
        ->and($rows->first()['label'])->toBe('Unknown')
        ->and($rows->first()['visitors'])->toBe(2);
});

it('maps Unknown labels to the filter sentinel', function (): void {
    expect(AnalyticsFilter::valueFromLabel('Unknown'))->toBe(AnalyticsFilter::UNKNOWN)
        ->and(AnalyticsFilter::valueFromLabel('google'))->toBe('google')
        ->and(AnalyticsFilter::labelFromValue(AnalyticsFilter::UNKNOWN))->toBe('Unknown')
        ->and(AnalyticsFilter::labelFromValue('google'))->toBe('google');
});

it('includes mediums and Unknown in filter options', function (): void {
    makeAnalyticsSession('m1', ['utm_source' => 'google', 'utm_medium' => 'cpc', 'utm_campaign' => 'spring']);

    $options = app(AnalyticsQueryService::class)
        ->getFilterOptions(DateRange::fromPreset('today'));

    expect($options)->toHaveKeys(['sources', 'mediums', 'campaigns'])
        ->and($options['sources'])->toHaveKey(AnalyticsFilter::UNKNOWN)
        ->and($options['mediums'])->toHaveKey('cpc')
        ->and($options['campaigns'])->toHaveKey('spring');
});
