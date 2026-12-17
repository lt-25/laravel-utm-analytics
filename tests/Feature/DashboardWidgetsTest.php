<?php

use Filament\Facades\Filament;
use Filament\Panel;
use Livewire\Livewire;
use Lt25\UtmAnalytics\Filament\Pages\UtmAnalyticsDashboard;
use Lt25\UtmAnalytics\Filament\UtmAnalyticsPlugin;
use Lt25\UtmAnalytics\Filament\Widgets\EventsConversionsWidget;
use Lt25\UtmAnalytics\Filament\Widgets\GeoWidget;
use Lt25\UtmAnalytics\Filament\Widgets\PagesWidget;
use Lt25\UtmAnalytics\Filament\Widgets\ReferrersWidget;
use Lt25\UtmAnalytics\Filament\Widgets\TechWidget;
use Lt25\UtmAnalytics\Filament\Widgets\TrafficChartWidget;
use Lt25\UtmAnalytics\Filament\Widgets\TrafficStatsWidget;
use Lt25\UtmAnalytics\Filament\Widgets\UtmBreakdownWidget;
use Lt25\UtmAnalytics\Filament\Widgets\WeekdaysHeatmapWidget;

beforeEach(function (): void {
    $panel = Panel::make()
        ->id('admin')
        ->path('admin')
        ->plugin(UtmAnalyticsPlugin::make());

    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);

    makeAnalyticsSession('w1', [
        'utm_source' => 'aiefl_0712_wp',
        'utm_medium' => 'whatsapp',
        'hostname' => 'jobs.example.com',
        'referrer_domain' => 'google.com',
        'os' => 'Android',
        'country' => 'IN',
        'language' => 'en-US',
        'screen_resolution' => '390x844',
    ]);
    makeAnalyticsSession('w2', ['utm_source' => 'aiefl_0712_email', 'utm_medium' => 'email', 'os' => 'Windows', 'country' => 'US']);
});

it('renders the stats cards for the selected date range', function (): void {
    Livewire::test(TrafficStatsWidget::class, ['pageFilters' => ['preset' => 'today']])
        ->assertOk()
        ->assertSee('Unique Visitors')
        ->assertSee('Avg. Session Duration');
});

it('renders the traffic chart and switches between line and bar', function (): void {
    Livewire::test(TrafficChartWidget::class, ['pageFilters' => ['preset' => 'today']])
        ->assertOk()
        ->assertSet('filter', 'line')
        ->assertSeeHtml('data-chart-type="line"')
        ->set('filter', 'bar')
        ->assertSet('filter', 'bar')
        ->assertSeeHtml('data-chart-type="bar"')
        ->assertDontSeeHtml('data-chart-type="line"');
});

it('switches UTM tabs and shows the expandable modal with search', function (): void {
    Livewire::test(UtmBreakdownWidget::class, ['pageFilters' => ['preset' => 'today']])
        ->assertSee('aiefl_0712_wp')
        ->set('utmTab', 'utm_medium')
        ->assertSee('whatsapp')
        ->set('showModal', true)
        ->assertSee('UTM Mediums breakdown')
        ->set('utmSearch', 'zzz-no-such-value')
        ->assertSee('No matching UTM records.');
});

it('dispatches click-to-filter events from the UTM breakdown widget', function (): void {
    Livewire::test(UtmBreakdownWidget::class, ['pageFilters' => ['preset' => 'today']])
        ->assertSeeHtml('utm-dash-filter-btn')
        ->call('applyUtmFilter', 'aiefl_0712_wp')
        ->assertDispatched('utm-analytics-apply-utm-filter', dimension: 'utm_source', value: 'aiefl_0712_wp')
        ->call('clearUtmFilters')
        ->assertDispatched('utm-analytics-clear-utm-filters');
});

it('applies and clears UTM filters on the dashboard from drill-down events', function (): void {
    Livewire::test(UtmAnalyticsDashboard::class)
        ->set('filters.preset', 'today')
        ->call('applyUtmFilter', 'utm_source', 'aiefl_0712_wp')
        ->assertSet('filters.utm_source', 'aiefl_0712_wp')
        ->assertSet('filters.utm_medium', null)
        ->assertSet('filters.utm_campaign', null)
        ->call('applyUtmFilter', 'utm_medium', 'whatsapp')
        ->assertSet('filters.utm_medium', 'whatsapp')
        ->assertSet('filters.utm_source', null)
        ->call('clearUtmFilters')
        ->assertSet('filters.utm_source', null)
        ->assertSet('filters.utm_medium', null)
        ->assertSet('filters.utm_campaign', null);
});

it('switches pages to hostname and referrers to channels', function (): void {
    Livewire::test(PagesWidget::class, ['pageFilters' => ['preset' => 'today']])
        ->set('pagesTab', 'hostname')
        ->assertSee('jobs.example.com');

    Livewire::test(ReferrersWidget::class, ['pageFilters' => ['preset' => 'today']])
        ->assertSee('google.com')
        ->set('referrersTab', 'channels')
        ->assertSee('Social')
        ->assertSee('Email');
});

it('renders the tech and geo sub-menus including screens and languages', function (): void {
    Livewire::test(TechWidget::class, ['pageFilters' => ['preset' => 'today']])
        ->assertSee('Android')
        ->set('techTab', 'screen_resolution')
        ->assertSee('390x844');

    Livewire::test(GeoWidget::class, ['pageFilters' => ['preset' => 'today']])
        ->assertSee('IN')
        ->set('geoTab', 'language')
        ->assertSee('en-US');
});

it('renders events and the weekday heatmap', function (): void {
    Livewire::test(EventsConversionsWidget::class, ['pageFilters' => ['preset' => 'today']])
        ->assertOk()
        ->assertSee('No conversion events recorded yet.');

    Livewire::test(WeekdaysHeatmapWidget::class, ['pageFilters' => ['preset' => 'today']])
        ->assertOk()
        ->assertSee('Weekdays');
});

it('renders the dashboard page with date filters and the export action', function (): void {
    Livewire::test(UtmAnalyticsDashboard::class)
        ->assertOk()
        ->assertSee('Export CSV')
        ->set('filters.preset', 'today')
        ->assertOk();
});

it('exports a dataset from the dashboard header action', function (): void {
    Livewire::test(UtmAnalyticsDashboard::class)
        ->set('filters.preset', 'today')
        ->callAction('exportCsv', ['dataset' => 'utm_source'])
        ->assertHasNoActionErrors();
});
