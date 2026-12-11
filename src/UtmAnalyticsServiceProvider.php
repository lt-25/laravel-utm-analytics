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

            $this->publishes($this->missingMigrationPaths(), 'utm-analytics-migrations');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/utm-analytics'),
            ], 'utm-analytics-views');
        }
    }

    /**
     * Migration stubs shipped with the package, keyed by stub path with their migration names.
     *
     * Order matters: the table is created first, then columns are added in later releases.
     *
     * @return array<string, string>
     */
    protected function migrationStubs(): array
    {
        return [
            __DIR__.'/../database/migrations/create_utm_analytics_tables.php.stub' => 'create_utm_analytics_tables',
            __DIR__.'/../database/migrations/add_screen_and_language_to_utm_analytics_sessions.php.stub' => 'add_screen_and_language_to_utm_analytics_sessions',
            __DIR__.'/../database/migrations/add_funnels_links_and_custom_params_tables.php.stub' => 'add_funnels_links_and_custom_params_tables',
        ];
    }

    /**
     * Only publish migrations that are not already in the application, so
     * `vendor:publish --tag=utm-analytics-migrations` is safe to re-run after upgrading.
     *
     * @return array<string, string>
     */
    protected function missingMigrationPaths(): array
    {
        $paths = [];
        $offset = 0;

        foreach ($this->migrationStubs() as $stub => $name) {
            $existing = glob(database_path('migrations/*_'.$name.'.php')) ?: [];

            if ($existing !== []) {
                continue;
            }

            // Offset each timestamp by one second so fresh installs keep the stub order.
            $timestamp = date('Y_m_d_His', time() + $offset++);
            $paths[$stub] = database_path('migrations/'.$timestamp.'_'.$name.'.php');
        }

        return $paths;
    }
}
