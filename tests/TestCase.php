<?php

namespace Lt25\UtmAnalytics\Tests;

use Illuminate\Foundation\Application;
use Lt25\UtmAnalytics\UtmAnalyticsServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        $migration = include __DIR__.'/../database/migrations/create_utm_analytics_tables.php.stub';
        $migration->up();
    }

    /**
     * @param  Application  $app
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            UtmAnalyticsServiceProvider::class,
        ];
    }

    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $app['config']->set('utm-analytics.queue.enabled', false);
    }
}
