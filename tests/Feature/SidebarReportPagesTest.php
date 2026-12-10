<?php

use Filament\Facades\Filament;
use Filament\Panel;
use Livewire\Livewire;
use Lt25\UtmAnalytics\Facades\UtmAnalytics;
use Lt25\UtmAnalytics\Filament\Pages\AudienceAndTechPage;
use Lt25\UtmAnalytics\Filament\Pages\EventsAndGoalsPage;
use Lt25\UtmAnalytics\Filament\Pages\PagesAndReferrersPage;
use Lt25\UtmAnalytics\Filament\Pages\UtmAttributionPage;
use Lt25\UtmAnalytics\Filament\UtmAnalyticsPlugin;
use Lt25\UtmAnalytics\Models\AnalyticsEvent;
use Lt25\UtmAnalytics\Models\AnalyticsPageView;
use Lt25\UtmAnalytics\Services\AnalyticsExporter;
use Lt25\UtmAnalytics\Support\AnalyticsFilter;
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

it('counts real-time active visitors in the last 30 minutes', function (): void {
    makeAnalyticsSession('active_1', [
        'visitor_hash' => 'v_active_1',
        'started_at' => now()->subMinutes(10),
        'ended_at' => now()->subMinutes(5),
    ]);
    makeAnalyticsSession('old_1', [
        'visitor_hash' => 'v_old_1',
        'started_at' => now()->subHours(2),
        'ended_at' => now()->subHours(2),
    ]);

    expect(UtmAnalytics::getActiveVisitors(30))->toBe(1);
});

it('filters analytics queries and CSV exports by global UTM filter', function (): void {
    $s1 = makeAnalyticsSession('s_ig', [
        'visitor_hash' => 'v_ig',
        'utm_source' => 'instagram',
        'utm_campaign' => 'spring',
    ]);
    $s2 = makeAnalyticsSession('s_li', [
        'visitor_hash' => 'v_li',
        'utm_source' => 'linkedin',
        'utm_campaign' => 'hiring',
    ]);

    AnalyticsPageView::create(['session_id' => $s1->id, 'path' => '/jobs/ig', 'viewed_at' => now()]);
    AnalyticsPageView::create(['session_id' => $s2->id, 'path' => '/jobs/li', 'viewed_at' => now()]);

    $filter = AnalyticsFilter::fromArray(['utm_source' => 'instagram']);
    $range = DateRange::fromPreset('today');

    $overview = UtmAnalytics::getOverview($range, $filter);
    $pages = UtmAnalytics::getPages($range, 'pages', 10, $filter);
    $export = app(AnalyticsExporter::class)->build($range, 'pages', $filter);

    expect($overview['unique_visitors'])->toBe(1)
        ->and($pages->pluck('label')->all())->toBe(['/jobs/ig'])
        ->and($export['rows'])->toBe([['/jobs/ig', 1]]);
});

it('renders UTM Attribution report page with tabs, search, and CSV export', function (): void {
    makeAnalyticsSession('u1', ['utm_source' => 'instagram', 'utm_medium' => 'social', 'utm_campaign' => 'launch']);
    makeAnalyticsSession('u2', ['utm_source' => 'linkedin', 'utm_medium' => 'cpc', 'utm_campaign' => 'hiring']);

    Livewire::test(UtmAttributionPage::class)
        ->assertOk()
        ->assertSee('instagram')
        ->assertSee('linkedin')
        ->set('search', 'insta')
        ->assertSee('instagram')
        ->assertDontSee('linkedin')
        ->call('setTab', 'utm_campaign')
        ->set('search', '')
        ->assertSee('launch')
        ->callAction('exportCsv')
        ->assertFileDownloaded();
});

it('renders Pages & Referrers report page across tabs', function (): void {
    $session = makeAnalyticsSession('p1', [
        'hostname' => 'jobs.example.com',
        'referrer_domain' => 'google.com',
        'entry_path' => '/jobs',
    ]);
    AnalyticsPageView::create(['session_id' => $session->id, 'path' => '/jobs/laravel', 'viewed_at' => now()]);

    Livewire::test(PagesAndReferrersPage::class)
        ->assertOk()
        ->assertSee('/jobs/laravel')
        ->call('setTab', 'hostname')
        ->assertSee('jobs.example.com')
        ->call('setTab', 'channels')
        ->assertSee('Organic Search')
        ->callAction('exportCsv')
        ->assertFileDownloaded();
});

it('renders Events & Goals report page with Summary and Event Log tabs', function (): void {
    $session = makeAnalyticsSession('e1');
    AnalyticsEvent::create([
        'session_id' => $session->id,
        'name' => 'job_applied',
        'meta' => ['job_id' => 99],
        'occurred_at' => now(),
    ]);

    Livewire::test(EventsAndGoalsPage::class)
        ->assertOk()
        ->assertSee('job_applied')
        ->call('setTab', 'event_log')
        ->assertSee('job_applied')
        ->assertSee('"job_id":99')
        ->callAction('exportCsv')
        ->assertFileDownloaded();
});

it('renders Audience & Tech report page across dimensions', function (): void {
    makeAnalyticsSession('a1', [
        'os' => 'Linux',
        'browser' => 'Firefox',
        'device' => 'desktop',
        'screen_resolution' => '1920x1080',
        'country' => 'IN',
        'language' => 'en-US',
    ]);

    Livewire::test(AudienceAndTechPage::class)
        ->assertOk()
        ->assertSee('Linux')
        ->call('setTab', 'screen_resolution')
        ->assertSee('1920x1080')
        ->call('setTab', 'language')
        ->assertSee('en-US')
        ->callAction('exportCsv')
        ->assertFileDownloaded();
});
