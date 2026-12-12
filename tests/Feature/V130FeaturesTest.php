<?php

use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Lt25\UtmAnalytics\Facades\UtmAnalytics;
use Lt25\UtmAnalytics\Filament\Pages\AnalyticsSettingsPage;
use Lt25\UtmAnalytics\Filament\Pages\FunnelsPage;
use Lt25\UtmAnalytics\Filament\Pages\UtmBuilderPage;
use Lt25\UtmAnalytics\Filament\UtmAnalyticsPlugin;
use Lt25\UtmAnalytics\Filament\Widgets\TrafficChartWidget;
use Lt25\UtmAnalytics\Models\AnalyticsEvent;
use Lt25\UtmAnalytics\Models\AnalyticsFunnel;
use Lt25\UtmAnalytics\Models\AnalyticsLink;
use Lt25\UtmAnalytics\Models\AnalyticsPageView;
use Lt25\UtmAnalytics\Models\AnalyticsSession;
use Lt25\UtmAnalytics\Services\AnalyticsQueryService;
use Lt25\UtmAnalytics\Support\DateRange;

beforeEach(function (): void {
    $panel = Panel::make()
        ->id('admin')
        ->path('admin')
        ->default()
        ->plugin(UtmAnalyticsPlugin::make());

    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);
});

it('tracks configured custom query parameters into sessions.custom_params', function (): void {
    config(['utm-analytics.tracked_query_params' => ['ref', 'test_param']]);
    Route::middleware('web')->get('/landing', fn () => 'OK');

    $this->withHeaders([
        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/125.0.0.0 Safari/537.36',
    ])->get('/landing?utm_source=google&test_param=hello&ignored=1')->assertOk();

    $session = AnalyticsSession::first();

    expect($session->utm_source)->toBe('google')
        ->and($session->custom_params)->toBe(['test_param' => 'hello']);
});

it('builds UTM URLs with standard and custom query parameters', function (): void {
    $url = UtmAnalytics::buildUrl('https://example.com/pricing', [
        'utm_source' => 'instagram',
        'utm_medium' => 'social',
        'utm_campaign' => 'spring',
    ], [
        'test_param' => 'google',
    ]);

    expect($url)->toBe('https://example.com/pricing?utm_source=instagram&utm_medium=social&utm_campaign=spring&test_param=google');
});

it('matches funnel event steps case-insensitively by exact event name', function (): void {
    $session = makeAnalyticsSession('case_evt', ['visitor_hash' => 'v_case']);
    AnalyticsEvent::create([
        'session_id' => $session->id,
        'name' => 'jobs_applied',
        'occurred_at' => now(),
    ]);

    $funnel = UtmAnalytics::getFunnel([
        ['type' => 'event', 'value' => 'Jobs_Applied', 'label' => 'Applied'],
    ], 'today');

    expect($funnel)->toHaveCount(1)
        ->and($funnel[0]['visitors'])->toBe(1);
});

it('computes generic multi-step conversion funnels with drop-off rates', function (): void {
    $s1 = makeAnalyticsSession('f1', ['visitor_hash' => 'v1']);
    $s2 = makeAnalyticsSession('f2', ['visitor_hash' => 'v2']);
    $s3 = makeAnalyticsSession('f3', ['visitor_hash' => 'v3']);

    // All 3 visit /pricing, 2 visit /checkout, 1 completes signup
    foreach ([$s1, $s2, $s3] as $s) {
        AnalyticsPageView::create(['session_id' => $s->id, 'path' => '/pricing', 'viewed_at' => now()]);
    }
    foreach ([$s1, $s2] as $s) {
        AnalyticsPageView::create(['session_id' => $s->id, 'path' => '/checkout', 'viewed_at' => now()]);
    }
    AnalyticsEvent::create(['session_id' => $s1->id, 'name' => 'signup_completed', 'occurred_at' => now()]);

    $funnel = UtmAnalytics::getFunnel([
        ['type' => 'path', 'value' => '/pricing', 'label' => 'Pricing'],
        ['type' => 'path', 'value' => '/checkout', 'label' => 'Checkout'],
        ['type' => 'event', 'value' => 'signup_completed', 'label' => 'Signed Up'],
    ], 'today');

    expect($funnel)->toHaveCount(3)
        ->and($funnel[0]['visitors'])->toBe(3)
        ->and($funnel[1]['visitors'])->toBe(2)
        ->and($funnel[2]['visitors'])->toBe(1)
        ->and($funnel[2]['conversion_rate'])->toBe(33.3)
        ->and($funnel[2]['drop_off'])->toBe(50.0);
});

it('attributes conversions and conversion rates by UTM dimension', function (): void {
    $s1 = makeAnalyticsSession('c1', ['visitor_hash' => 'v1', 'utm_source' => 'google']);
    $s2 = makeAnalyticsSession('c2', ['visitor_hash' => 'v2', 'utm_source' => 'google']);
    $s3 = makeAnalyticsSession('c3', ['visitor_hash' => 'v3', 'utm_source' => 'instagram']);

    AnalyticsEvent::create(['session_id' => $s1->id, 'name' => 'purchase', 'occurred_at' => now()]);
    AnalyticsEvent::create(['session_id' => $s3->id, 'name' => 'purchase', 'occurred_at' => now()]);

    $attribution = UtmAnalytics::getConversionAttribution('today', 'purchase', 'utm_source');

    $google = $attribution->firstWhere('label', 'google');
    $instagram = $attribution->firstWhere('label', 'instagram');

    expect($google['visitors'])->toBe(2)
        ->and($google['conversions'])->toBe(1)
        ->and($google['conversion_rate'])->toBe(50.0)
        ->and($instagram['conversion_rate'])->toBe(100.0);
});

it('filters and breaks down events by JSON metadata tags', function (): void {
    $s = makeAnalyticsSession('m1');
    AnalyticsEvent::create(['session_id' => $s->id, 'name' => 'plan_selected', 'meta' => ['plan' => 'pro'], 'occurred_at' => now()]);
    AnalyticsEvent::create(['session_id' => $s->id, 'name' => 'plan_selected', 'meta' => ['plan' => 'pro'], 'occurred_at' => now()]);
    AnalyticsEvent::create(['session_id' => $s->id, 'name' => 'plan_selected', 'meta' => ['plan' => 'starter'], 'occurred_at' => now()]);

    $queries = app(AnalyticsQueryService::class);
    $filtered = $queries->getRecentEvents(DateRange::fromPreset('today'), null, 50, null, 'plan', 'pro');
    $breakdown = UtmAnalytics::getEventMetaBreakdown('today', 'plan_selected', 'plan');

    expect($filtered)->toHaveCount(2)
        ->and($breakdown->first())->toBe(['label' => 'pro', 'count' => 2]);
});

it('caches overview queries when cache_ttl is enabled', function (): void {
    Cache::flush();
    config(['utm-analytics.cache_ttl' => 60]);

    makeAnalyticsSession('cache_1', ['visitor_hash' => 'v1']);
    $first = UtmAnalytics::getOverview('today');

    makeAnalyticsSession('cache_2', ['visitor_hash' => 'v2']);
    $cached = UtmAnalytics::getOverview('today');

    expect($first['unique_visitors'])->toBe(1)
        ->and($cached['unique_visitors'])->toBe(1);
});

it('renders Settings, Funnels GUI, UTM Builder GUI, and compare chart overlay', function (): void {
    Livewire::test(AnalyticsSettingsPage::class)
        ->assertOk()
        ->assertSee('Conversion Funnels')
        ->assertSee('UTM Link Builder');

    Livewire::test(FunnelsPage::class)
        ->assertOk()
        ->set('name', 'Main Funnel')
        ->set('steps', [
            ['type' => 'path', 'value' => '/', 'label' => 'Home'],
            ['type' => 'event', 'value' => 'signup', 'label' => 'Signup'],
        ])
        ->call('createFunnel')
        ->assertSee('Main Funnel');

    expect(AnalyticsFunnel::count())->toBe(1);

    Livewire::test(UtmBuilderPage::class)
        ->assertOk()
        ->set('name', 'Launch Link')
        ->set('baseUrl', 'https://example.com')
        ->set('utmSource', 'twitter')
        ->set('customParams', [['key' => 'test_param', 'value' => 'google']])
        ->call('saveLink')
        ->assertSee('Launch Link')
        ->assertSee('test_param=google');

    expect(AnalyticsLink::count())->toBe(1);

    Livewire::test(TrafficChartWidget::class)
        ->assertOk()
        ->set('filter', 'line_compare')
        ->assertOk();
});
