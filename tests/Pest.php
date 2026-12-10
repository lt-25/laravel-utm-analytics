<?php

use Lt25\UtmAnalytics\Models\AnalyticsSession;
use Lt25\UtmAnalytics\Tests\TestCase;

uses(TestCase::class)->in('Feature');

/**
 * Creates a session that started a few minutes ago (inside the "today" preset).
 *
 * @param  array<string, mixed>  $attributes
 */
function makeAnalyticsSession(string $key, array $attributes = []): AnalyticsSession
{
    return AnalyticsSession::create(array_merge([
        'session_key' => $key,
        'visitor_hash' => 'visitor_'.$key,
        'entry_path' => '/',
        'exit_path' => '/',
        'page_views_count' => 1,
        'duration_seconds' => 0,
        'started_at' => now()->subMinutes(5),
        'ended_at' => now()->subMinutes(5),
    ], $attributes));
}
