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
namespace SMCstylus\GeoIPRedirect\Block\Adminhtml\About;

class Index extends \SMCstylus\MainCore\Block\Adminhtml\AbstractAbout
{
    public function getModuleSystemName(): string { return 'SMCstylus_GeoIPRedirect'; }
    public function getIconClass(): string { return 'ri-earth-line'; }
    public function getConfigUrl(): ?string { return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smc_geoip_redirect']); }
    public function getHelpUrl(): ?string { return $this->getUrl('smcgeoipredirect/help/index'); }
    public function getSummary(): string { return (string)__('Independent country redirects with local MaxMind updates and aggregated statistics.'); }
    public function getCapabilityGroups(): array
    {
        return [['label' => (string)__('Country routing'), 'items' => [
            ['icon' => 'ri-earth-line', 'title' => (string)__('Local geolocation'), 'text' => (string)__('MaxMind MMDB or trusted Cloudflare headers. No external GeoIP platform is required.')],
            ['icon' => 'ri-route-line', 'title' => (string)__('Safe redirects'), 'text' => (string)__('Temporary redirects preserve the path and query string and run before the Magento page cache.')],
            ['icon' => 'ri-download-cloud-line', 'title' => (string)__('Database updates'), 'text' => (string)__('Manual queue and scheduled HTTPS downloads with validation and atomic replacement.')],
            ['icon' => 'ri-bar-chart-line', 'title' => (string)__('Private statistics'), 'text' => (string)__('Daily counters by country, destination and outcome without visitor identifiers.')],
        ]]];
    }
}
