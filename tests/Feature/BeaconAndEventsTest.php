<?php

use Lt25\UtmAnalytics\Facades\UtmAnalytics;
use Lt25\UtmAnalytics\Models\AnalyticsEvent;
use Lt25\UtmAnalytics\Models\AnalyticsSession;

it('tracks custom conversion events via facade and beacon endpoint', function (): void {
    $session = AnalyticsSession::create([
        'session_key' => 'sess_beacon',
        'visitor_hash' => 'vis_beacon',
        'entry_path' => '/jobs',
        'page_views_count' => 1,
        'duration_seconds' => 0,
        'started_at' => now(),
        'ended_at' => now(),
    ]);

    UtmAnalytics::trackEvent('job_applied', ['job_id' => 42], 'sess_beacon');

    expect(AnalyticsEvent::count())->toBe(1)
        ->and(AnalyticsEvent::first()->session_id)->toBe($session->id)
        ->and(AnalyticsEvent::first()->meta)->toBe(['job_id' => 42]);

    $this->postJson(route('utm-analytics.collect'), [
        'type' => 'duration',
        'session_key' => 'sess_beacon',
        'duration_seconds' => 95,
    ])->assertNoContent();

    expect($session->fresh()->duration_seconds)->toBe(95);
});
