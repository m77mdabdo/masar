<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Is this address safe for the server to fetch on an editor's say-so?
 *
 * Sources are configured by hand in the panel and then fetched by the server,
 * synchronously in the web process when an editor presses "check now". Without
 * a check that turns `intelligence.configure` into an arbitrary HTTP client
 * inside whatever network this server sits in, and the response comes back
 * into the inbox where it can be read — the status leaks through the
 * notification body even when the body will not parse.
 *
 * `RobotsPolicy` is not a control here, however much it looks like one. It
 * fails closed on an unreachable or 5xx robots.txt, and on a 401/403 — which
 * happens to block cloud metadata endpoints. But **404 means open**, and
 * almost every internal HTTP service returns 404 for /robots.txt.
 *
 * Checked before the request and again on every redirect: a public host that
 * redirects to 127.0.0.1 is the whole trick.
 */
final class PublicHttpUrl
{
    /**
     * The reason this URL may not be fetched, or null if it may.
     */
    public static function rejects(string $url): ?string
    {
        $parts = parse_url($url);

        if ($parts === false || ! isset($parts['host'])) {
            return 'unparseable url';
        }

        $scheme = strtolower($parts['scheme'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true)) {
            return 'scheme not allowed: '.($scheme === '' ? '(none)' : $scheme);
        }

        $host = trim($parts['host'], '[]');
        $addresses = self::addressesFor($host);

        /*
         * A name that does not resolve is allowed through.
         *
         * This blocked it at first, on a fail-closed instinct, and that was
         * wrong twice over. There is nothing to fail closed about: a host that
         * does not resolve cannot be reached, so the request fails on its own
         * and no internal service is exposed by letting it try. And blocking it
         * broke every caller that never makes a real request — the robots
         * policy's own tests fake the HTTP client against hosts under .test,
         * which by design resolve nowhere, and six of them failed on a guard
         * that was protecting against nothing.
         *
         * What this class is for is a name that resolves somewhere it should
         * not. That check is below and is unchanged.
         */

        foreach ($addresses as $ip) {
            if (! self::isPublic($ip)) {
                return 'host resolves to a non-public address: '.$ip;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private static function addressesFor(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return [$host];
        }

        $v4 = gethostbynamel($host) ?: [];

        $v6 = array_column(
            @dns_get_record($host, DNS_AAAA) ?: [],
            'ipv6'
        );

        return array_values(array_filter(array_merge($v4, $v6)));
    }

    private static function isPublic(string $ip): bool
    {
        $public = filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );

        if ($public === false) {
            return false;
        }

        // PHP's reserved-range flag does not know about carrier-grade NAT,
        // 100.64.0.0/10, which plenty of internal networks sit behind.
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            $long = ip2long($ip);

            if ($long !== false && ($long & 0xFFC00000) === (ip2long('100.64.0.0') & 0xFFC00000)) {
                return false;
            }
        }

        return true;
    }
}
