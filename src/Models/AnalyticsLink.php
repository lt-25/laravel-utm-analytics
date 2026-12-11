<?php

namespace Lt25\UtmAnalytics\Models;

use Illuminate\Database\Eloquent\Model;

class AnalyticsLink extends Model
{
    protected $guarded = [];

    public function getTable(): string
    {
        return config('utm-analytics.table_prefix', 'utm_analytics_').'links';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'custom_params' => 'array',
        ];
    }
}
