<?php

use Lt25\UtmAnalytics\Facades\UtmAnalytics;
use Lt25\UtmAnalytics\Models\AnalyticsPageView;
use Lt25\UtmAnalytics\Models\AnalyticsSession;

it('computes overview metrics, utm breakdown, pages, referrers, and tech stats', function (): void {
    $session1 = AnalyticsSession::create([
        'session_key' => 'sess_1',
        'visitor_hash' => 'vis_1',
        'entry_path' => '/jobs',
        'exit_path' => '/jobs/1',
        'referrer_domain' => 'google.com',
        'utm_source' => 'aiefl_0712_wp',
        'utm_medium' => 'whatsapp',
        'utm_campaign' => 'dec_launch',
        'country' => 'IN',
        'os' => 'Android',
        'browser' => 'Chrome',
        'device' => 'Mobile',
        'page_views_count' => 2,
        'duration_seconds' => 120,
        'started_at' => now()->subHour(),
        'ended_at' => now()->subMinutes(58),
    ]);

    $session2 = AnalyticsSession::create([
        'session_key' => 'sess_2',
        'visitor_hash' => 'vis_2',
        'entry_path' => '/ai-tools',
        'exit_path' => '/ai-tools',
        'referrer_domain' => null,
        'utm_source' => 'aiefl_0712_email',
        'utm_medium' => 'email',
        'utm_campaign' => 'dec_launch',
        'country' => 'US',
        'os' => 'Windows',
        'browser' => 'Edge',
        'device' => 'Desktop',
        'page_views_count' => 1,
        'duration_seconds' => 0,
        'started_at' => now()->subMinutes(30),
        'ended_at' => now()->subMinutes(30),
    ]);

    AnalyticsPageView::create(['session_id' => $session1->id, 'path' => '/jobs', 'viewed_at' => now()->subHour()]);
    AnalyticsPageView::create(['session_id' => $session1->id, 'path' => '/jobs/1', 'viewed_at' => now()->subMinutes(58)]);
    AnalyticsPageView::create(['session_id' => $session2->id, 'path' => '/ai-tools', 'viewed_at' => now()->subMinutes(30)]);

    $overview = UtmAnalytics::getOverview('today');

    expect($overview['unique_visitors'])->toBe(2)
        ->and($overview['sessions'])->toBe(2)
        ->and($overview['page_views'])->toBe(3)
        ->and($overview['bounce_rate'])->toBe(50.0)
        ->and($overview['avg_duration_seconds'])->toBe(60);

    $utmSources = UtmAnalytics::getUtmBreakdown('today', 'utm_source');
    expect($utmSources)->toHaveCount(2)
        ->and($utmSources->first()['percentage'])->toBe(50.0);

    $filtered = UtmAnalytics::getUtmBreakdown('today', 'utm_source', 'email');
    expect($filtered)->toHaveCount(1)
        ->and($filtered->first()['label'])->toBe('aiefl_0712_email');

    $referrers = UtmAnalytics::getReferrers('today');
    expect($referrers->pluck('label')->all())->toContain('google.com', 'Direct / None');
});
