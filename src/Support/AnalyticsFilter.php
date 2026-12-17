<?php

namespace Lt25\UtmAnalytics\Support;

use Illuminate\Database\Eloquent\Builder;

class AnalyticsFilter
{
    /** Sentinel used by the Filament dashboard when drilling into blank/missing UTM values ("Unknown"). */
    public const UNKNOWN = '__unknown__';

    public function __construct(
        public readonly ?string $utmSource = null,
        public readonly ?string $utmMedium = null,
        public readonly ?string $utmCampaign = null,
    ) {}

    /**
     * @param  array<string, mixed>|null  $filters
     */
    public static function fromArray(?array $filters): self
    {
        return new self(
            self::normalize($filters['utm_source'] ?? null),
            self::normalize($filters['utm_medium'] ?? null),
            self::normalize($filters['utm_campaign'] ?? null),
        );
    }

    public function isEmpty(): bool
    {
        return $this->utmSource === null
            && $this->utmMedium === null
            && $this->utmCampaign === null;
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function applyToSessions(Builder $query): Builder
    {
        $this->applyDimension($query, 'utm_source', $this->utmSource);
        $this->applyDimension($query, 'utm_medium', $this->utmMedium);
        $this->applyDimension($query, 'utm_campaign', $this->utmCampaign);

        return $query;
    }

    /**
     * Apply filters when session columns are qualified (e.g. `analytics_sessions.utm_source`).
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function applyToJoinedSessions(Builder $query, string $sessionsTable): Builder
    {
        $this->applyDimension($query, "{$sessionsTable}.utm_source", $this->utmSource);
        $this->applyDimension($query, "{$sessionsTable}.utm_medium", $this->utmMedium);
        $this->applyDimension($query, "{$sessionsTable}.utm_campaign", $this->utmCampaign);

        return $query;
    }

    /**
     * Map a ranked-list label ("Unknown" or a real value) to a filter sentinel/value.
     */
    public static function valueFromLabel(string $label): string
    {
        return $label === 'Unknown' ? self::UNKNOWN : $label;
    }

    /**
     * Human label for an active filter value (including the Unknown sentinel).
     */
    public static function labelFromValue(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return $value === self::UNKNOWN ? 'Unknown' : $value;
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     */
    protected function applyDimension(Builder $query, string $column, ?string $value): void
    {
        if ($value === null) {
            return;
        }

        if ($value === self::UNKNOWN) {
            $query->where(function (Builder $inner) use ($column): void {
                $inner->whereNull($column)->orWhere($column, '');
            });

            return;
        }

        $query->where($column, $value);
    }

    protected static function normalize(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            return null;
        }

        return $trimmed;
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function applyToSessionRelation(Builder $query): Builder
    {
        if ($this->isEmpty()) {
            return $query;
        }

        return $query->whereHas('session', fn (Builder $sessionQuery): Builder => $this->applyToSessions($sessionQuery));
    }
}
