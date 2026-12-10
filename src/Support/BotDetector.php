<?php

namespace Lt25\UtmAnalytics\Support;

class BotDetector
{
    /**
     * @var list<string>
     */
    private const BOT_PATTERNS = [
        'bot',
        'crawl',
        'spider',
        'slurp',
        'mediapartners',
        'lighthouse',
        'pagespeed',
        'headlesschrome',
        'phantomjs',
        'selenium',
        'puppeteer',
        'playwright',
        'curl/',
        'wget/',
        'python-requests',
        'go-http-client',
        'axios/',
        'postmanruntime',
        'insomnia',
        'uptimerobot',
        'pingdom',
        'statuscake',
        'datadog',
        'facebookexternalhit',
        'twitterbot',
        'linkedinbot',
        'whatsapp',
        'telegrambot',
        'discordbot',
        'slackbot',
        'ahrefs',
        'semrush',
        'mj12bot',
        'dotbot',
        'bingpreview',
        'yandex',
        'baiduspider',
        'duckduckbot',
        'applebot',
        'gptbot',
        'claudebot',
        'bytespider',
    ];

    public static function isBot(?string $userAgent): bool
    {
        if ($userAgent === null || trim($userAgent) === '') {
            return true;
        }

        $ua = strtolower($userAgent);

        foreach (self::BOT_PATTERNS as $pattern) {
            if (str_contains($ua, $pattern)) {
                return true;
            }
        }

        return false;
    }
}
