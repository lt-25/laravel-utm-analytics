<?php

use Lt25\UtmAnalytics\Models\AnalyticsSession;

it('prunes analytics sessions older than configured retention days', function (): void {
    AnalyticsSession::create([
        'session_key' => 'old_sess',
        'visitor_hash' => 'old_vis',
        'entry_path' => '/',
        'started_at' => now()->subDays(400),
    ]);

    AnalyticsSession::create([
        'session_key' => 'recent_sess',
        'visitor_hash' => 'recent_vis',
        'entry_path' => '/',
        'started_at' => now()->subDays(5),
    ]);

    $this->artisan('utm-analytics:prune', ['--days' => 30])
        ->assertSuccessful();

    expect(AnalyticsSession::count())->toBe(1)
        ->and(AnalyticsSession::first()->session_key)->toBe('recent_sess');
});
