<?php

namespace Lt25\UtmAnalytics\Support;

/**
 * Builds a SQL CASE expression that assigns each session to an acquisition channel.
 *
 * Rules come from the `utm-analytics.channels` config. Order of evaluation:
 * Paid -> Email -> Social -> Organic Search -> Referral -> Campaign -> Direct.
 */
class ChannelClassifier
{
    /**
     * @param  array<string, list<string>>|null  $rules
     * @return array{0: string, 1: list<string>} SQL fragment and its positional bindings
     */
    public static function sql(?array $rules = null): array
    {
        $rules ??= (array) config('utm-analytics.channels', []);

        $medium = "LOWER(COALESCE(utm_medium, ''))";
        $hasCampaign = '(utm_source IS NOT NULL OR utm_medium IS NOT NULL OR utm_campaign IS NOT NULL)';
        $hasReferrer = "COALESCE(referrer_domain, '') <> ''";

        [$paidSql, $paidBindings] = self::inList($medium, $rules['paid_mediums'] ?? []);
        [$emailSql, $emailBindings] = self::inList($medium, $rules['email_mediums'] ?? []);
        [$socialMediumSql, $socialMediumBindings] = self::inList($medium, $rules['social_mediums'] ?? []);
        [$socialDomainSql, $socialDomainBindings] = self::domainMatch($rules['social_domains'] ?? []);
        [$organicMediumSql, $organicMediumBindings] = self::inList($medium, $rules['organic_mediums'] ?? []);
        [$searchDomainSql, $searchDomainBindings] = self::domainMatch($rules['search_domains'] ?? []);

        $whens = [
            ["WHEN {$paidSql} THEN 'Paid'", $paidBindings],
            ["WHEN {$emailSql} THEN 'Email'", $emailBindings],
            ["WHEN ({$socialMediumSql} OR {$socialDomainSql}) THEN 'Social'", [...$socialMediumBindings, ...$socialDomainBindings]],
            ["WHEN ({$organicMediumSql} OR {$searchDomainSql}) THEN 'Organic Search'", [...$organicMediumBindings, ...$searchDomainBindings]],
            ["WHEN {$hasReferrer} THEN 'Referral'", []],
            ["WHEN {$hasCampaign} THEN 'Campaign'", []],
        ];

        $sql = 'CASE ';
        $bindings = [];

        foreach ($whens as [$clause, $clauseBindings]) {
            $sql .= $clause.' ';
            $bindings = [...$bindings, ...$clauseBindings];
        }

        $sql .= "ELSE 'Direct' END";

        return [$sql, $bindings];
    }

    /**
     * @param  list<string>  $values
     * @return array{0: string, 1: list<string>}
     */
    protected static function inList(string $expression, array $values): array
    {
        $values = self::normalize($values);

        if ($values === []) {
            return ['1 = 0', []];
        }

        return [
            $expression.' IN ('.implode(',', array_fill(0, count($values), '?')).')',
            $values,
        ];
    }

    /**
     * Matches referrer domains exactly, or with a trailing "*" wildcard (LIKE).
     *
     * @param  list<string>  $domains
     * @return array{0: string, 1: list<string>}
     */
    protected static function domainMatch(array $domains): array
    {
        $exact = [];
        $patterns = [];

        foreach (self::normalize($domains) as $domain) {
            if (str_contains($domain, '*')) {
                $patterns[] = str_replace('*', '%', $domain);
            } else {
                $exact[] = $domain;
            }
        }

        $expression = "LOWER(COALESCE(referrer_domain, ''))";
        $conditions = [];
        $bindings = [];

        if ($exact !== []) {
            $conditions[] = $expression.' IN ('.implode(',', array_fill(0, count($exact), '?')).')';
            $bindings = [...$bindings, ...$exact];
        }

        foreach ($patterns as $pattern) {
            $conditions[] = $expression.' LIKE ?';
            $bindings[] = $pattern;
        }

        if ($conditions === []) {
            return ['1 = 0', []];
        }

        return ['('.implode(' OR ', $conditions).')', $bindings];
    }

    /**
     * @param  list<string>  $values
     * @return list<string>
     */
    protected static function normalize(array $values): array
    {
        $clean = [];

        foreach ($values as $value) {
            $value = strtolower(trim((string) $value));

            if ($value !== '') {
                $clean[] = $value;
            }
        }

        return array_values(array_unique($clean));
    }
}
