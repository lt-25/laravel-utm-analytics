<?php

namespace Lt25\UtmAnalytics\Support;

use Illuminate\Database\Eloquent\Builder;

class AnalyticsFilter
{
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
        $source = isset($filters['utm_source']) && is_string($filters['utm_source']) && trim($filters['utm_source']) !== ''
            ? trim($filters['utm_source'])
            : null;

        $medium = isset($filters['utm_medium']) && is_string($filters['utm_medium']) && trim($filters['utm_medium']) !== ''
            ? trim($filters['utm_medium'])
            : null;

        $campaign = isset($filters['utm_campaign']) && is_string($filters['utm_campaign']) && trim($filters['utm_campaign']) !== ''
            ? trim($filters['utm_campaign'])
            : null;

        return new self($source, $medium, $campaign);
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
        if ($this->utmSource !== null) {
            $query->where('utm_source', $this->utmSource);
        }

        if ($this->utmMedium !== null) {
            $query->where('utm_medium', $this->utmMedium);
        }

        if ($this->utmCampaign !== null) {
            $query->where('utm_campaign', $this->utmCampaign);
        }

        return $query;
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
