<?php

use Illuminate\Support\Facades\Route;
use Lt25\UtmAnalytics\Models\AnalyticsSession;

beforeEach(function (): void {
    Route::middleware('web')->get('/jobs', fn () => 'Jobs Page');
});

it('captures the primary browser language on web visits', function (): void {
    $this->withHeaders([
        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/125.0.0.0 Safari/537.36',
        'Accept-Language' => 'en-us,en;q=0.9,hi;q=0.8',
    ])->get('/jobs')->assertOk();

    expect(AnalyticsSession::first()->language)->toBe('en-US');
});

it('ignores malformed Accept-Language headers', function (): void {
    $this->withHeaders([
        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/125.0.0.0 Safari/537.36',
        'Accept-Language' => '*',
    ])->get('/jobs')->assertOk();

    expect(AnalyticsSession::first()->language)->toBeNull();
});

it('stores the screen resolution sent by the beacon', function (): void {
    makeAnalyticsSession('sess_screen');

    $this->postJson(route('utm-analytics.collect'), [
        'type' => 'duration',
        'session_key' => 'sess_screen',
        'duration_seconds' => 30,
        'screen' => '1920x1080',
    ])->assertNoContent();

    expect(AnalyticsSession::where('session_key', 'sess_screen')->first()->screen_resolution)->toBe('1920x1080');
});

it('rejects screen values that are not WIDTHxHEIGHT', function (): void {
    makeAnalyticsSession('sess_bad_screen');

    $this->postJson(route('utm-analytics.collect'), [
        'type' => 'duration',
        'session_key' => 'sess_bad_screen',
        'duration_seconds' => 30,
        'screen' => '<script>alert(1)</script>',
    ])->assertNoContent();

    expect(AnalyticsSession::where('session_key', 'sess_bad_screen')->first()->screen_resolution)->toBeNull();
});
