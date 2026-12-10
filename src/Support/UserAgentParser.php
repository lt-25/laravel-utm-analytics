<?php

namespace Lt25\UtmAnalytics\Support;

class UserAgentParser
{
    /**
     * @return array{os: string, browser: string, device: string}
     */
    public static function parse(?string $userAgent): array
    {
        if ($userAgent === null || trim($userAgent) === '') {
            return [
                'os' => 'Unknown',
                'browser' => 'Unknown',
                'device' => 'Unknown',
            ];
        }

        $ua = $userAgent;

        $os = match (true) {
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') || str_contains($ua, 'iPod') => 'iOS',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'CrOS') => 'Chrome OS',
            str_contains($ua, 'Macintosh') || str_contains($ua, 'Mac OS') => 'Mac',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Other',
        };

        $browser = match (true) {
            str_contains($ua, 'Edg/') || str_contains($ua, 'Edge/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Chrome/') || str_contains($ua, 'CriOS/') => 'Chrome',
            str_contains($ua, 'Safari/') && ! str_contains($ua, 'Chrome') => 'Safari',
            default => 'Other',
        };

        $device = match (true) {
            str_contains($ua, 'iPad') || str_contains($ua, 'Tablet') => 'Tablet',
            str_contains($ua, 'Mobile') || str_contains($ua, 'iPhone') || str_contains($ua, 'Android') => 'Mobile',
            default => 'Desktop',
        };

        return [
            'os' => $os,
            'browser' => $browser,
            'device' => $device,
        ];
    }
}
