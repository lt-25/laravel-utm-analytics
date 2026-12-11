<?php

namespace Lt25\UtmAnalytics\Jobs;

use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Lt25\UtmAnalytics\Models\AnalyticsPageView;
use Lt25\UtmAnalytics\Models\AnalyticsSession;

class RecordAnalyticsHitJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(public array $payload) {}

    public function handle(): void
    {
        $occurredAt = CarbonImmutable::parse($this->payload['occurred_at'] ?? now());
        $sessionKey = (string) $this->payload['session_key'];
        $path = (string) ($this->payload['path'] ?? '/');

        $session = AnalyticsSession::query()
            ->where('session_key', $sessionKey)
            ->first();

        if ($session === null) {
            $session = AnalyticsSession::query()->create([
                'session_key' => $sessionKey,
                'visitor_hash' => (string) $this->payload['visitor_hash'],
                'hostname' => $this->payload['hostname'] ?? null,
                'entry_path' => $path,
                'exit_path' => $path,
                'referrer_domain' => $this->payload['referrer_domain'] ?? null,
                'referrer_url' => $this->payload['referrer_url'] ?? null,
                'utm_source' => $this->payload['utm_source'] ?? null,
                'utm_medium' => $this->payload['utm_medium'] ?? null,
                'utm_campaign' => $this->payload['utm_campaign'] ?? null,
                'utm_term' => $this->payload['utm_term'] ?? null,
                'utm_content' => $this->payload['utm_content'] ?? null,
                'country' => $this->payload['country'] ?? null,
                'os' => $this->payload['os'] ?? 'Unknown',
                'browser' => $this->payload['browser'] ?? 'Unknown',
                'device' => $this->payload['device'] ?? 'Unknown',
                'language' => $this->payload['language'] ?? null,
                'custom_params' => $this->payload['custom_params'] ?? null,
                'page_views_count' => 1,
                'duration_seconds' => 0,
                'started_at' => $occurredAt,
                'ended_at' => $occurredAt,
            ]);
        } else {
            $duration = max(
                $session->duration_seconds,
                (int) $session->started_at->diffInSeconds($occurredAt)
            );

            $updates = [
                'exit_path' => $path,
                'page_views_count' => $session->page_views_count + 1,
                'duration_seconds' => $duration,
                'ended_at' => $occurredAt,
            ];

            if ($session->language === null && ! empty($this->payload['language'])) {
                $updates['language'] = $this->payload['language'];
            }

            if (! empty($this->payload['custom_params']) && is_array($this->payload['custom_params'])) {
                $existing = is_array($session->custom_params) ? $session->custom_params : [];
                $updates['custom_params'] = array_merge($existing, $this->payload['custom_params']);
            }

            if ($session->utm_source === null && ! empty($this->payload['utm_source'])) {
                $updates['utm_source'] = $this->payload['utm_source'];
                $updates['utm_medium'] = $this->payload['utm_medium'] ?? null;
                $updates['utm_campaign'] = $this->payload['utm_campaign'] ?? null;
                $updates['utm_term'] = $this->payload['utm_term'] ?? null;
                $updates['utm_content'] = $this->payload['utm_content'] ?? null;
            }

            $session->update($updates);
        }

        AnalyticsPageView::query()->create([
            'session_id' => $session->id,
            'path' => $path,
            'viewed_at' => $occurredAt,
        ]);
    }
}
