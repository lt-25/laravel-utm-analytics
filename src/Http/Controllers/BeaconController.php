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
}
