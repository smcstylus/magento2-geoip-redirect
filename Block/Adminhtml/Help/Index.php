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
namespace SMCstylus\GeoIPRedirect\Block\Adminhtml\Help;

class Index extends \SMCstylus\MainCore\Block\Adminhtml\AbstractHelp
{
    public function getModuleSystemName(): string { return 'SMCstylus_GeoIPRedirect'; }
    public function getIconClass(): string { return 'ri-earth-line'; }
    public function getConfigUrl(): ?string { return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smc_geoip_source']); }
    public function getAboutUrl(): ?string { return $this->getUrl('smcgeoipredirect/about/index'); }
    public function getDocSections(): array
    {
        return [
            ['id' => 'start', 'title' => (string)__('Getting started'), 'blocks' => [
                ['type' => 'ol', 'items' => [
                    (string)__('Open GeoIP Source. Select MaxMind and enter the path to a country MMDB under Magento var.'),
                    (string)__('To download updates, save your own MaxMind account ID and license key. Open MaxMind Database and queue a secure refresh.'),
                    (string)__('Open Redirect Rules. Set the source hostname, add country-to-subdomain rows, then enable redirects. Disable any previous country redirect module.'),
                    (string)__('Test an IP from GeoIP Source, then check the storefront and Statistics.'),
                ]],
            ]],
            ['id' => 'rules', 'title' => (string)__('Rules and exclusions'), 'blocks' => [
                ['type' => 'p', 'text' => (string)__('RO → ro sends a visitor from Romania to ro.example.com. The * row handles other countries and unknown locations. Regional subdomains never redirect again. Paths and query strings are preserved; all redirects use HTTP 302 with no-store headers.')],
                ['type' => 'p', 'text' => (string)__('Provider errors keep the visitor on the current page. Checkout, customer, APIs, admin, assets, store switching, POST and AJAX requests are excluded. Add custom path prefixes or enable crawler exclusion in Redirect Rules.')],
                ['type' => 'note', 'text' => (string)__('Settings apply globally to the source domain. There is no redirect cookie: every eligible root-domain visit is evaluated again.')],
            ]],
            ['id' => 'providers', 'title' => (string)__('Providers and cache'), 'blocks' => [
                ['type' => 'p', 'text' => (string)__('MaxMind resolves public IPv4 and IPv6 addresses locally. Cloudflare mode accepts CF-IPCountry only from a configured trusted proxy; use MaxMind as its fallback if needed. Forwarded client IPs are checked from right to left through the trusted proxy chain.')],
                ['type' => 'warn', 'text' => (string)__('Trust only your actual proxies. They must remove forged country headers and append or replace X-Forwarded-For. Never trust the whole Internet or an arbitrary client-supplied header.')],
                ['type' => 'p', 'text' => (string)__('Lookup caching uses Magento cache and hashed keys. A TTL of zero disables it. Replacing the MMDB invalidates lookup keys automatically. Rule edits take effect without waiting for lookup cache expiry.')],
            ]],
            ['id' => 'updates', 'title' => (string)__('MMDB updates'), 'blocks' => [
                ['type' => 'p', 'text' => (string)__('Credentials are encrypted by Magento and masked in admin. Cron checks the update queue every five minutes. Automatic updates can run daily, weekly or monthly. Off disables automatic downloads but still allows a manual queue request.')],
                ['type' => 'p', 'text' => (string)__('Downloads use the fixed MaxMind HTTPS endpoint. Only the country database is extracted, validated and atomically activated. A lock prevents simultaneous updates. Failed scheduled downloads retry after one hour and leave the existing database intact.')],
                ['type' => 'note', 'text' => (string)__('The MMDB page shows availability, file size, build date and last job status. A warning appears for databases older than 35 days. A queued job needs a working Magento cron.')],
            ]],
            ['id' => 'statistics', 'title' => (string)__('Statistics'), 'blocks' => [
                ['type' => 'p', 'text' => (string)__('View today, 7, 30 or 90 days of evaluated requests, redirects, unmatched rules and unavailable providers. Counters group by country and destination host. Excluded requests are not counted. All dates use UTC.')],
                ['type' => 'p', 'text' => (string)__('No visitor IP, full URL or tracking cookie is stored in statistics. Daily cleanup keeps 90 days. Turn collection off in Redirect Rules; existing counters remain until normal retention removes them.')],
            ]],
            ['id' => 'cache', 'title' => (string)__('Full-page cache and deployment'), 'blocks' => [
                ['type' => 'warn', 'text' => (string)__('The redirect runs before Magento built-in full-page cache. If Varnish or a CDN serves the source hostname without reaching PHP, configure that hostname to bypass its page cache. Regional storefront pages may remain cached.')],
                ['type' => 'p', 'text' => (string)__('The initial install imports existing georedirect country-map settings when present and preserves the original values. New settings are never overwritten. Disable the previous redirect module to prevent two handlers from running.')],
            ]],
        ];
    }
}
