<?php

namespace Lt25\UtmAnalytics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnalyticsSession extends Model
{
    protected $guarded = [];

    public function getTable(): string
    {
        return config('utm-analytics.table_prefix', 'utm_analytics_').'sessions';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'page_views_count' => 'integer',
            'duration_seconds' => 'integer',
            'custom_params' => 'array',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function pageViews(): HasMany
    {
        return $this->hasMany(AnalyticsPageView::class, 'session_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(AnalyticsEvent::class, 'session_id');
    }
}
