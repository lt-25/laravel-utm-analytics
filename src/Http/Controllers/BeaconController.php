<?php

namespace Lt25\UtmAnalytics\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Lt25\UtmAnalytics\Models\AnalyticsEvent;
use Lt25\UtmAnalytics\Models\AnalyticsSession;

class BeaconController extends Controller
{
    public function collect(Request $request): Response
    {
        if (! config('utm-analytics.enabled', true)) {
            return response()->noContent();
        }

        $cookieName = (string) config('utm-analytics.cookie_name', 'utm_analytics_sid');
        $sessionKey = (string) ($request->cookie($cookieName) ?? $request->input('session_key', ''));

        $session = $sessionKey !== ''
            ? AnalyticsSession::query()->where('session_key', $sessionKey)->first()
            : null;

        $type = (string) $request->input('type', 'event');

        $screen = $this->sanitizeScreen($request->input('screen'));

        if ($session !== null && $screen !== null && $session->screen_resolution === null) {
            $session->update(['screen_resolution' => $screen]);
        }

        if ($type === 'duration' && $session !== null) {
            $seconds = max(0, min(86400, (int) $request->input('duration_seconds', 0)));

            if ($seconds > $session->duration_seconds) {
                $session->update([
                    'duration_seconds' => $seconds,
                    'ended_at' => now(),
                ]);
            }

            return response()->noContent();
        }

        $eventName = trim((string) $request->input('name', ''));

        if ($eventName !== '') {
            $meta = $request->input('meta');

            AnalyticsEvent::query()->create([
                'session_id' => $session?->id,
                'name' => mb_substr($eventName, 0, 120),
                'meta' => is_array($meta) ? $meta : null,
                'occurred_at' => now(),
            ]);
        }

        return response()->noContent();
    }

    /**
     * Accepts only "WIDTHxHEIGHT" strings such as "1920x1080".
     */
    protected function sanitizeScreen(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{3,5}x\d{3,5}$/', $value)) {
            return null;
        }

        return $value;
    }
}
