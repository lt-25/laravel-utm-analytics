<?php

namespace Lt25\UtmAnalytics\Models;

use Illuminate\Database\Eloquent\Model;

class AnalyticsFunnel extends Model
{
    protected $guarded = [];

    public function getTable(): string
    {
        return config('utm-analytics.table_prefix', 'utm_analytics_').'funnels';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'steps' => 'array',
        ];
    }
}
