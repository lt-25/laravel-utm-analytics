<?php

namespace Lt25\UtmAnalytics\Console\Commands;

use Illuminate\Console\Command;
use Lt25\UtmAnalytics\Models\AnalyticsEvent;
use Lt25\UtmAnalytics\Models\AnalyticsPageView;
use Lt25\UtmAnalytics\Models\AnalyticsSession;

class PruneAnalyticsCommand extends Command
{
    protected $signature = 'utm-analytics:prune {--days= : Override retention days from config}';

    protected $description = 'Prune UTM analytics records older than the configured retention period';

    public function handle(): int
    {
        $daysOption = $this->option('days');
        $days = $daysOption !== null
            ? (int) $daysOption
            : config('utm-analytics.retention_days');

        if ($days === null || $days <= 0) {
            $this->info('Retention days not configured. Skipping prune.');

            return self::SUCCESS;
        }

        $cutoff = now()->subDays((int) $days);

        $deletedEvents = AnalyticsEvent::query()->where('occurred_at', '<', $cutoff)->delete();
        $deletedViews = AnalyticsPageView::query()->where('viewed_at', '<', $cutoff)->delete();
        $deletedSessions = AnalyticsSession::query()->where('started_at', '<', $cutoff)->delete();

        $this->info("Pruned {$deletedSessions} sessions, {$deletedViews} page views, and {$deletedEvents} events older than {$days} days.");

        return self::SUCCESS;
    }
}
