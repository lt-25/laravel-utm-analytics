<?php

namespace Lt25\UtmAnalytics\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Lt25\UtmAnalytics\Jobs\RecordAnalyticsHitJob;
use Lt25\UtmAnalytics\Support\BotDetector;
use Lt25\UtmAnalytics\Support\UserAgentParser;
use Symfony\Component\HttpFoundation\Response;

class TrackUtmVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if (! $this->shouldTrack($request, $response)) {
            return $response;
        }

        $cookieName = (string) config('utm-analytics.cookie_name', 'utm_analytics_sid');
        $sessionKey = (string) $request->cookie($cookieName, '');

        if ($sessionKey === '') {
            $sessionKey = Str::random(40);
        }

        $userAgent = $request->userAgent();
        $parsedUa = UserAgentParser::parse($userAgent);
        $referrerUrl = $request->headers->get('referer');
        $referrerDomain = $this->extractReferrerDomain($referrerUrl, $request->getHost());

        $payload = [
            'session_key' => $sessionKey,
            'visitor_hash' => $this->makeVisitorHash($request),
            'hostname' => $request->getHost(),
            'path' => '/'.ltrim($request->path(), '/'),
            'referrer_domain' => $referrerDomain,
            'referrer_url' => $referrerUrl ? Str::limit($referrerUrl, 1000, '') : null,
            'utm_source' => $this->cleanParam($request->query('utm_source')),
            'utm_medium' => $this->cleanParam($request->query('utm_medium')),
            'utm_campaign' => $this->cleanParam($request->query('utm_campaign')),
            'utm_term' => $this->cleanParam($request->query('utm_term')),
            'utm_content' => $this->cleanParam($request->query('utm_content')),
            'custom_params' => $this->extractCustomParams($request),
            'country' => $this->detectCountry($request),
            'os' => $parsedUa['os'],
            'browser' => $parsedUa['browser'],
            'device' => $parsedUa['device'],
            'language' => $this->detectLanguage($request),
            'occurred_at' => now()->toIso8601String(),
        ];

        $this->dispatchHit($payload);

        $timeoutMinutes = (int) config('utm-analytics.session_timeout_minutes', 30);
        $response->headers->setCookie(
            cookie($cookieName, $sessionKey, $timeoutMinutes, '/', null, $request->isSecure(), true, false, 'Lax')
        );

        return $response;
    }

    protected function shouldTrack(Request $request, Response $response): bool
    {
        if (! config('utm-analytics.enabled', true)) {
            return false;
        }

        if (! $request->isMethod('GET')) {
            return false;
        }

        if ($request->expectsJson() || $request->ajax() || $request->hasHeader('X-Livewire')) {
            return false;
        }

        if ($response->getStatusCode() >= 400) {
            return false;
        }

        if (config('utm-analytics.ignore_bots', true) && BotDetector::isBot($request->userAgent())) {
            return false;
        }

        $path = ltrim($request->path(), '/');

        foreach ((array) config('utm-analytics.excluded_paths', []) as $pattern) {
            if (Str::is($pattern, $path)) {
                return false;
            }
        }

        return true;
    }

    protected function makeVisitorHash(Request $request): string
    {
        $ip = (string) $request->ip();
        $ua = (string) $request->userAgent();
        $date = now()->toDateString();
        $salt = (string) config('app.key', 'utm-analytics');

        return hash('sha256', $ip.'|'.$ua.'|'.$date.'|'.$salt);
    }

    protected function extractReferrerDomain(?string $referrerUrl, string $currentHost): ?string
    {
        if ($referrerUrl === null || trim($referrerUrl) === '') {
            return null;
        }

        $host = parse_url($referrerUrl, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return null;
        }

        $normalized = strtolower(preg_replace('/^www\./', '', $host) ?? $host);
        $currentNormalized = strtolower(preg_replace('/^www\./', '', $currentHost) ?? $currentHost);

        if ($normalized === $currentNormalized) {
            return null;
        }

        return $normalized;
    }

    protected function detectCountry(Request $request): ?string
    {
        $country = $request->headers->get('CF-IPCountry')
            ?? $request->headers->get('X-Country-Code');

        if ($country === null || strlen($country) !== 2 || strtoupper($country) === 'XX') {
            return null;
        }

        return strtoupper($country);
    }

    /**
     * Returns the browser's primary preferred language (e.g. "en-US"), or null when missing or malformed.
     */
    protected function detectLanguage(Request $request): ?string
    {
        $header = (string) $request->headers->get('Accept-Language', '');

        if (trim($header) === '') {
            return null;
        }

        $primary = trim(explode(';', explode(',', $header)[0])[0]);

        if (! preg_match('/^[a-zA-Z]{2,8}(-[a-zA-Z0-9]{1,8})*$/', $primary)) {
            return null;
        }

        $parts = explode('-', $primary);
        $normalized = [strtolower($parts[0])];

        foreach (array_slice($parts, 1) as $part) {
            $normalized[] = strlen($part) === 2 ? strtoupper($part) : ucfirst(strtolower($part));
        }

        return Str::limit(implode('-', $normalized), 35, '');
    }

    protected function cleanParam(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : Str::limit($trimmed, 255, '');
    }

    /**
     * Captures configured custom query parameters (e.g. ref, gclid, test_param).
     *
     * @return array<string, string>|null
     */
    protected function extractCustomParams(Request $request): ?array
    {
        $configured = (array) config('utm-analytics.tracked_query_params', []);

        if ($configured === []) {
            return null;
        }

        $all = $request->query();
        $captureAll = in_array('*', $configured, true);
        $ignored = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', '_token', 'password', 'token', 'signature', 'expires'];
        $allowed = array_map('strtolower', $configured);
        $result = [];

        foreach ($all as $key => $value) {
            if (! is_string($key) || $key === '') {
                continue;
            }

            $lowerKey = strtolower($key);

            if (in_array($lowerKey, $ignored, true)) {
                continue;
            }

            if (! $captureAll && ! in_array($lowerKey, $allowed, true)) {
                continue;
            }

            $cleaned = $this->cleanParam($value);

            if ($cleaned !== null) {
                $result[Str::limit($key, 64, '')] = $cleaned;
            }
        }

        return $result !== [] ? $result : null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function dispatchHit(array $payload): void
    {
        if (config('utm-analytics.queue.enabled', true)) {
            $pending = RecordAnalyticsHitJob::dispatch($payload);

            if ($connection = config('utm-analytics.queue.connection')) {
                $pending->onConnection($connection);
            }

            if ($queue = config('utm-analytics.queue.name')) {
                $pending->onQueue($queue);
            }

            return;
        }

        RecordAnalyticsHitJob::dispatchSync($payload);
    }
}
