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

namespace SMCstylus\GeoIPRedirect\Model\Config\Backend;

use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\LocalizedException;
use SMCstylus\GeoIPRedirect\Model\Policy;

class Setting extends Value
{
    public function beforeSave()
    {
        if (!is_scalar($this->getValue()) && $this->getValue() !== null) {
            throw new LocalizedException(__('Invalid setting value.'));
        }
        $value = trim((string)$this->getValue());
        $field = basename($this->getPath());
        $valid = true;
        if ($field === 'domain') {
            $value = strtolower($value);
            $valid = $value === '' || Policy::domain($value);
        } elseif ($field === 'provider') {
            $valid = in_array($value, ['maxmind', 'cloudflare'], true);
        } elseif ($field === 'fallback') {
            $valid = in_array($value, ['none', 'maxmind'], true);
        } elseif ($field === 'frequency') {
            $valid = in_array($value, ['off', 'daily', 'weekly', 'monthly'], true);
        } elseif ($field === 'cache_ttl') {
            $valid = ctype_digit($value) && (int)$value <= 604800;
        } elseif ($field === 'path') {
            $relative = str_starts_with($value, BP . '/') ? substr($value, strlen(BP) + 1) : $value;
            $valid = str_starts_with($relative, 'var/') && str_ends_with($relative, '.mmdb')
                && !preg_match('~(?:^|/)\.\.(?:/|$)|[\x00-\x20\\\\]~', $relative);
            $value = $relative;
        } elseif ($field === 'trusted_proxies') {
            foreach (preg_split('/[\r\n,]+/', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $range) {
                $parts = explode('/', trim($range));
                $valid = count($parts) <= 2 && (bool)filter_var($parts[0], FILTER_VALIDATE_IP);
                if (isset($parts[1])) {
                    $valid = $valid && ctype_digit($parts[1]) && (int)$parts[1] > 0 && (int)$parts[1] <= (str_contains($parts[0], ':') ? 128 : 32);
                }
                if (!$valid) {
                    break;
                }
            }
        } elseif ($field === 'paths') {
            foreach (preg_split('/[\r\n,]+/', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $path) {
                if (!str_starts_with(trim($path), '/') || preg_match('/[\x00-\x1f]/', trim($path))) {
                    $valid = false;
                }
            }
        } else {
            $valid = in_array($value, ['0', '1'], true);
        }
        if (!$valid) {
            throw new LocalizedException(__('Invalid value for %1. Check the field instructions.', $field));
        }
        $this->setValue($value);
        return parent::beforeSave();
    }
}
