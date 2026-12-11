<?php

namespace Lt25\UtmAnalytics\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Lt25\UtmAnalytics\Filament\Pages\AnalyticsSettingsPage;
use Lt25\UtmAnalytics\Filament\Pages\AudienceAndTechPage;
use Lt25\UtmAnalytics\Filament\Pages\EventsAndGoalsPage;
use Lt25\UtmAnalytics\Filament\Pages\FunnelsPage;
use Lt25\UtmAnalytics\Filament\Pages\PagesAndReferrersPage;
use Lt25\UtmAnalytics\Filament\Pages\UtmAnalyticsDashboard;
use Lt25\UtmAnalytics\Filament\Pages\UtmAttributionPage;
use Lt25\UtmAnalytics\Filament\Pages\UtmBuilderPage;

class UtmAnalyticsPlugin implements Plugin
{
    protected ?string $navigationGroup = 'Analytics';

    protected string $navigationLabel = 'UTM Analytics';

    protected ?int $navigationSort = 10;

    protected string $navigationIcon = 'heroicon-o-chart-bar';

    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): static
    {
        /** @var static $plugin */
        $plugin = filament(app(static::class)->getId());

        return $plugin;
    }

    public function getId(): string
    {
        return 'utm-analytics';
    }

    public function register(Panel $panel): void
    {
        $panel->pages([
            UtmAnalyticsDashboard::class,
            UtmAttributionPage::class,
            PagesAndReferrersPage::class,
            EventsAndGoalsPage::class,
            AudienceAndTechPage::class,
            AnalyticsSettingsPage::class,
            FunnelsPage::class,
            UtmBuilderPage::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        // Self-contained dashboard styles. Injected only on the analytics pages, so the
        // host app's Tailwind/theme build does not need to scan this package.
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            fn () => view('utm-analytics::filament.partials.styles'),
            scopes: [
                UtmAnalyticsDashboard::class,
                UtmAttributionPage::class,
                PagesAndReferrersPage::class,
                EventsAndGoalsPage::class,
                AudienceAndTechPage::class,
                AnalyticsSettingsPage::class,
                FunnelsPage::class,
                UtmBuilderPage::class,
            ],
        );
    }

    public function navigationGroup(?string $group): static
    {
        $this->navigationGroup = $group;

        return $this;
    }

    public function getNavigationGroup(): ?string
    {
        return $this->navigationGroup;
    }

    public function navigationLabel(string $label): static
    {
        $this->navigationLabel = $label;

        return $this;
    }

    public function getNavigationLabel(): string
    {
        return $this->navigationLabel;
    }

    public function navigationSort(?int $sort): static
    {
        $this->navigationSort = $sort;

        return $this;
    }

    public function getNavigationSort(): ?int
    {
        return $this->navigationSort;
    }

    public function navigationIcon(string $icon): static
    {
        $this->navigationIcon = $icon;

        return $this;
    }

    public function getNavigationIcon(): string
    {
        return $this->navigationIcon;
    }
}
