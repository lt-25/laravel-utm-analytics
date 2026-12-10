<?php

use Illuminate\Support\Facades\Route;
use Lt25\UtmAnalytics\Models\AnalyticsPageView;
use Lt25\UtmAnalytics\Models\AnalyticsSession;

beforeEach(function (): void {
    Route::middleware('web')->get('/jobs', fn () => 'Jobs Page');
    Route::middleware('web')->get('/jobs/laravel-dev', fn () => 'Job Detail');
    Route::middleware('web')->get('/admin/dashboard', fn () => 'Admin');
});

it('tracks utm parameters, referrer, device, and country on web visits', function (): void {
    $response = $this->withHeaders([
        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/125.0.0.0 Safari/537.36',
        'Referer' => 'https://www.google.com/search?q=laravel+jobs',
        'CF-IPCountry' => 'IN',
    ])->get('/jobs?utm_source=aiefl_0712_wp&utm_medium=whatsapp&utm_campaign=dec_launch');

    $response->assertOk();

    expect(AnalyticsSession::count())->toBe(1)
        ->and(AnalyticsPageView::count())->toBe(1);

    $session = AnalyticsSession::first();

    expect($session->utm_source)->toBe('aiefl_0712_wp')
        ->and($session->utm_medium)->toBe('whatsapp')
        ->and($session->utm_campaign)->toBe('dec_launch')
        ->and($session->referrer_domain)->toBe('google.com')
        ->and($session->country)->toBe('IN')
        ->and($session->os)->toBe('Windows')
        ->and($session->browser)->toBe('Chrome')
        ->and($session->device)->toBe('Desktop')
        ->and($session->entry_path)->toBe('/jobs');
});

it('ignores bots and excluded admin paths', function (): void {
    $this->withHeaders([
        'User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
    ])->get('/jobs?utm_source=bot_test')->assertOk();

    $this->withHeaders([
        'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 Chrome/125.0.0.0',
    ])->get('/admin/dashboard?utm_source=admin_test')->assertOk();

    expect(AnalyticsSession::count())->toBe(0);
});
