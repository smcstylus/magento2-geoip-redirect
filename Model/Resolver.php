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

use GeoIp2\Database\Reader;
use GeoIp2\Exception\AddressNotFoundException;
use Magento\Framework\App\CacheInterface;
use Psr\Log\LoggerInterface;

class Resolver
{
    public function __construct(
        private readonly Config $config,
        private readonly CacheInterface $cache,
        private readonly LoggerInterface $logger
    ) {}

    /** @return array{ok:bool,country:string,provider:string,error:string} */
    public function lookup(string $ip, string $trustedCountry = '', bool $useCache = true): array
    {
        if ($this->config->get('source/general/provider') === 'cloudflare' && Policy::country($trustedCountry)) {
            return ['ok' => true, 'country' => $trustedCountry, 'provider' => 'cloudflare', 'error' => ''];
        }
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return ['ok' => true, 'country' => '', 'provider' => 'none', 'error' => ''];
        }
        $providers = array_unique([$this->config->get('source/general/provider'), $this->config->get('source/general/fallback')]);
        $last = ['ok' => false, 'country' => '', 'provider' => 'none', 'error' => 'No provider is configured.'];
        foreach ($providers as $provider) {
            if (!in_array($provider, ['maxmind'], true)) {
                continue;
            }
            $signature = $this->config->mmdbPath() . (string)@filemtime($this->config->mmdbPath());
            $key = 'SMC_GEOIP_' . hash('sha256', $provider . '|' . $signature . '|' . $ip);
            $ttl = max(0, min(604800, (int)$this->config->get('source/general/cache_ttl')));
            try {
                $cached = $useCache && $ttl > 0 ? $this->cache->load($key) : false;
            } catch (\Throwable) {
                $cached = false;
            }
            $result = $cached ? json_decode($cached, true) : null;
            if (!is_array($result) || !isset($result['ok'], $result['country'], $result['provider'], $result['error'])) {
                $result = $this->maxmind($ip);
                if ($useCache && $ttl > 0) {
                    try {
                        $this->cache->save(json_encode($result), $key, ['SMC_GEOIP'], $result['ok'] ? $ttl : min(30, $ttl));
                    } catch (\Throwable) {
                        // The lookup remains usable when the cache backend is unavailable.
                    }
                }
            }
            $last = $result;
            if ($result['ok'] && $result['country'] !== '') {
                return $result;
            }
        }
        return $last;
    }

    private function maxmind(string $ip): array
    {
        $reader = null;
        try {
            $reader = new Reader($this->config->mmdbPath());
            $country = strtoupper((string)$reader->country($ip)->country->isoCode);
            return ['ok' => true, 'country' => Policy::country($country) ? $country : '', 'provider' => 'maxmind', 'error' => ''];
        } catch (AddressNotFoundException) {
            return ['ok' => true, 'country' => '', 'provider' => 'maxmind', 'error' => ''];
        } catch (\Throwable) {
            return $this->failure('maxmind', 'The local MaxMind database is missing, unreadable or invalid.');
        } finally {
            $reader?->close();
        }
    }

    private function failure(string $provider, string $message): array
    {
        if ($this->config->enabled('redirect/general/logging')) {
            $this->logger->warning('[SMCstylus_GeoIPRedirect] ' . $message);
        }
        return ['ok' => false, 'country' => '', 'provider' => $provider, 'error' => $message];
    }
}
