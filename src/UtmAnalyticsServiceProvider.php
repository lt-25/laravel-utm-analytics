<?php

namespace Lt25\UtmAnalytics;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Lt25\UtmAnalytics\Console\Commands\PruneAnalyticsCommand;
use Lt25\UtmAnalytics\Http\Middleware\TrackUtmVisit;
use Lt25\UtmAnalytics\Services\AnalyticsQueryService;

class UtmAnalyticsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/utm-analytics.php', 'utm-analytics');

        $this->app->singleton(AnalyticsQueryService::class);
        $this->app->singleton(UtmAnalyticsManager::class);
    }

    public function boot(Router $router): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'utm-analytics');

        if (config('utm-analytics.auto_register_middleware', true)) {
            $kernel = $this->app->make(Kernel::class);

            if (method_exists($kernel, 'appendMiddlewareToGroup')) {
                $kernel->appendMiddlewareToGroup('web', TrackUtmVisit::class);
            } else {
                $router->pushMiddlewareToGroup('web', TrackUtmVisit::class);
            }
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                PruneAnalyticsCommand::class,
            ]);

            $this->publishes([
                __DIR__.'/../config/utm-analytics.php' => config_path('utm-analytics.php'),
            ], 'utm-analytics-config');

            $this->publishes([
                __DIR__.'/../database/migrations/create_utm_analytics_tables.php.stub' => database_path('migrations/'.date('Y_m_d_His').'_create_utm_analytics_tables.php'),
            ], 'utm-analytics-migrations');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/utm-analytics'),
            ], 'utm-analytics-views');
        }
    }
}
