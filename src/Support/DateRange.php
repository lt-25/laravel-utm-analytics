<?php

namespace Lt25\UtmAnalytics\Support;

use Carbon\CarbonImmutable;

class DateRange
{
    public function __construct(
        public readonly CarbonImmutable $start,
        public readonly CarbonImmutable $end,
        public readonly string $preset = 'past_7_days',
    ) {}

    public static function fromPreset(string $preset, ?string $customStart = null, ?string $customEnd = null): self
    {
        $now = CarbonImmutable::now();

        return match ($preset) {
            'past_hour' => new self($now->subHour(), $now, $preset),
            'today' => new self($now->startOfDay(), $now->endOfDay(), $preset),
            'yesterday' => new self($now->subDay()->startOfDay(), $now->subDay()->endOfDay(), $preset),
            'month_to_date' => new self($now->startOfMonth(), $now->endOfDay(), $preset),
            'last_month' => new self($now->subMonthNoOverflow()->startOfMonth(), $now->subMonthNoOverflow()->endOfMonth(), $preset),
            'past_14_days' => new self($now->subDays(13)->startOfDay(), $now->endOfDay(), $preset),
            'past_30_days' => new self($now->subDays(29)->startOfDay(), $now->endOfDay(), $preset),
            'past_quarter' => new self($now->subDays(89)->startOfDay(), $now->endOfDay(), $preset),
            'past_half_year' => new self($now->subDays(179)->startOfDay(), $now->endOfDay(), $preset),
            'past_year' => new self($now->subDays(364)->startOfDay(), $now->endOfDay(), $preset),
            'all_time' => new self(CarbonImmutable::create(2020, 1, 1)->startOfDay(), $now->endOfDay(), $preset),
            'custom' => new self(
                $customStart ? CarbonImmutable::parse($customStart)->startOfDay() : $now->subDays(6)->startOfDay(),
                $customEnd ? CarbonImmutable::parse($customEnd)->endOfDay() : $now->endOfDay(),
                'custom',
            ),
            default => new self($now->subDays(6)->startOfDay(), $now->endOfDay(), 'past_7_days'),
        };
    }

    /**
     * Builds a range from Filament page filters (`preset`, `customStart`, `customEnd`).
     *
     * @param  array<string, mixed>|null  $filters
     */
    public static function fromFilters(?array $filters): self
    {
        $filters ??= [];

        return self::fromPreset(
            (string) ($filters['preset'] ?? 'past_7_days'),
            isset($filters['customStart']) && $filters['customStart'] !== '' ? (string) $filters['customStart'] : null,
            isset($filters['customEnd']) && $filters['customEnd'] !== '' ? (string) $filters['customEnd'] : null,
        );
    }

    public function previousPeriod(): self
    {
        $diffSeconds = max(1, (int) $this->start->diffInSeconds($this->end));
        $prevEnd = $this->start->subSecond();
        $prevStart = $prevEnd->subSeconds($diffSeconds);

        return new self($prevStart, $prevEnd, 'previous');
    }

    public function isHourly(): bool
    {
        return $this->start->diffInHours($this->end) <= 48;
    }

    /**
     * @return array<string, string>
     */
    public static function presets(): array
    {
        return [
            'past_hour' => 'Past Hour',
            'today' => 'Today',
            'yesterday' => 'Yesterday',
            'month_to_date' => 'Month to Date',
            'last_month' => 'Last Month',
            'past_7_days' => 'Past 7 Days',
            'past_14_days' => 'Past 14 Days',
            'past_30_days' => 'Past 30 Days',
            'past_quarter' => 'Past Quarter',
            'past_half_year' => 'Past Half Year',
            'past_year' => 'Past Year',
            'all_time' => 'All Time',
            'custom' => 'Custom Range',
        ];
    }
}
