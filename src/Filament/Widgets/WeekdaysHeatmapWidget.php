<?php

namespace Lt25\UtmAnalytics\Filament\Widgets;

class WeekdaysHeatmapWidget extends AnalyticsWidget
{
    protected string $view = 'utm-analytics::filament.widgets.weekdays-heatmap';

    protected int|string|array $columnSpan = 'full';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $grid = $this->queries()->getWeekdayHeatmap($this->range(), $this->filter());
        $max = 0;

        foreach ($grid as $hours) {
            $max = max($max, ...array_values($hours));
        }

        return [
            'grid' => $grid,
            'max' => $max,
            'days' => [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'],
        ];
    }
}
