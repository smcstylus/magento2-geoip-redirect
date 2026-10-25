<?php
/**
 * SMCstylus_GeoIPRedirect – Independent country redirects and database management.
 *
 * @package   SMCstylus_GeoIPRedirect
 * @version   1.0.0
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-geoip-redirect
 */
declare(strict_types=1);

namespace SMCstylus\GeoIPRedirect\Model;

use Symfony\Component\HttpFoundation\IpUtils;

class Policy
{
    public static function domain(string $value): bool
    {
        return strlen($value) <= 253 && (bool)preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/D', $value);
    }

    public static function subdomain(string $value): bool
    {
        return (bool)preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/D', $value);
    }

    public static function country(string $value): bool
    {
        return (bool)preg_match('/^[A-Z]{2}$/D', $value) && !in_array($value, ['XX', 'ZZ'], true);
    }

    public static function clientIp(string $remote, string $forwarded, array $trusted): string
    {
        if (!filter_var($remote, FILTER_VALIDATE_IP)) {
            return '';
        }
        if (!$trusted || !IpUtils::checkIp($remote, $trusted)) {
            return $remote;
        }
        $chain = array_map('trim', explode(',', $forwarded));
        if (count($chain) > 32) {
            return $remote;
        }
        $current = $remote;
        foreach (array_reverse($chain) as $candidate) {
            if (!IpUtils::checkIp($current, $trusted)) {
                break;
            }
            if (!filter_var($candidate, FILTER_VALIDATE_IP)) {
                return $remote;
            }
            $current = $candidate;
        }
        return $current;
    }

    public static function eligible(string $host, string $domain, string $method, string $uri, bool $ajax, string $agent, bool $skipBots, array $excluded): bool
    {
        $host = strtolower(explode(':', $host)[0]);
        if (!self::domain($domain) || !in_array($host, [$domain, 'www.' . $domain], true)
            || !in_array($method, ['GET', 'HEAD'], true) || $ajax
            || preg_match('/[\x00-\x20\x7f\\\\]/', $uri) || !str_starts_with($uri, '/')) {
            return false;
        }
        if ($skipBots && preg_match('/bot|crawler|spider|slurp|bingpreview|facebookexternalhit/i', $agent)) {
            return false;
        }
        $path = rawurldecode(explode('?', $uri, 2)[0]);
        foreach ($excluded as $prefix) {
            if ($prefix !== '' && str_starts_with($path, $prefix)) {
                return false;
            }
        }
        return true;
    }

    public static function target(string $country, array $rules, string $domain, string $scheme, string $uri): ?string
    {
        if (!self::domain($domain) || !in_array($scheme, ['http', 'https'], true)
            || !str_starts_with($uri, '/') || preg_match('/[\x00-\x20\x7f\\\\]/', $uri)) {
            return null;
        }
        $map = [];
        foreach ($rules as $row) {
            if (!is_array($row) || !is_string($row['country'] ?? null) || !is_string($row['subdomain'] ?? null)) {
                continue;
            }
            $code = strtoupper($row['country']);
            if (($code === '*' || self::country($code)) && self::subdomain($row['subdomain'])) {
                $map[$code] = $row['subdomain'];
            }
        }
        $subdomain = $map[$country] ?? $map['*'] ?? null;
        return $subdomain === null ? null : $scheme . '://' . $subdomain . '.' . $domain . $uri;
    }
}
