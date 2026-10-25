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

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;

class Config
{
    public function __construct(
        private readonly ScopeConfigInterface $config,
        private readonly EncryptorInterface $encryptor
    ) {}

    public function get(string $path): string
    {
        return (string)$this->config->getValue('smc_geoip_' . $path);
    }

    public function enabled(string $path = 'redirect/general/enabled'): bool
    {
        return $this->get($path) === '1';
    }

    public function secret(string $path): string
    {
        return $this->encryptor->decrypt($this->get($path));
    }

    public function lines(string $path): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $this->get($path)) ?: [])));
    }

    public function rules(): array
    {
        $rows = json_decode($this->get('redirect/general/rules'), true);
        return is_array($rows) ? $rows : [];
    }

    public function mmdbPath(): string
    {
        $path = $this->get('source/maxmind/path');
        return str_starts_with($path, '/') ? $path : BP . '/' . $path;
    }
}
