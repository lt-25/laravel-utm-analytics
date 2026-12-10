<?php

use Lt25\UtmAnalytics\Facades\UtmAnalytics;

it('classifies acquisition channels with the configured rules', function (): void {
    makeAnalyticsSession('paid', ['utm_medium' => 'cpc', 'utm_source' => 'google_ads', 'referrer_domain' => 'google.com']);
    makeAnalyticsSession('email', ['utm_medium' => 'Email', 'utm_source' => 'newsletter']);
    makeAnalyticsSession('social', ['referrer_domain' => 'l.instagram.com']);
    makeAnalyticsSession('organic', ['referrer_domain' => 'google.co.in']);
    makeAnalyticsSession('referral', ['referrer_domain' => 'news.example.com']);
    makeAnalyticsSession('campaign', ['utm_source' => 'partner_x', 'utm_medium' => 'partner_banner']);
    makeAnalyticsSession('direct');

    $channels = UtmAnalytics::getChannels('today')->pluck('visitors', 'label')->all();

    expect($channels)->toMatchArray([
        'Paid' => 1,
        'Email' => 1,
        'Social' => 1,
        'Organic Search' => 1,
        'Referral' => 1,
        'Campaign' => 1,
        'Direct' => 1,
    ]);
});

it('groups pages by hostname and tech breakdowns by screen and language', function (): void {
    makeAnalyticsSession('a', ['hostname' => 'jobs.example.com', 'screen_resolution' => '1920x1080', 'language' => 'en-US', 'device' => 'Desktop']);
    makeAnalyticsSession('b', ['hostname' => 'jobs.example.com', 'screen_resolution' => '390x844', 'language' => 'hi-IN', 'device' => 'Mobile']);
    makeAnalyticsSession('c', ['hostname' => 'ai.example.com', 'screen_resolution' => null, 'language' => null]);

    $hosts = UtmAnalytics::getPages('today', 'hostname');

    expect($hosts->first())->toMatchArray(['label' => 'jobs.example.com', 'count' => 2])
        ->and(UtmAnalytics::getTechBreakdown('today', 'screen_resolution')->pluck('label')->all())
        ->toContain('1920x1080', '390x844', 'Unknown')
        ->and(UtmAnalytics::getTechBreakdown('today', 'language')->pluck('label')->all())
        ->toContain('en-US', 'hi-IN', 'Unknown')
        ->and(UtmAnalytics::getTechBreakdown('today', 'device')->pluck('label')->all())
        ->toContain('Desktop', 'Mobile');
});

it('falls back to os for unknown tech dimensions instead of injecting SQL', function (): void {
    makeAnalyticsSession('a', ['os' => 'Android']);

    $rows = UtmAnalytics::getTechBreakdown('today', 'id; DROP TABLE x');

    expect($rows->pluck('label')->all())->toContain('Android');
});
