<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="media/readme/logo-light.svg">
  <img src="media/readme/logo.svg" alt="SMCstylus" width="72">
</picture>

# GeoIP Redirect

**Independent country redirects for Magento 2 with local MaxMind updates and privacy-friendly statistics.**

[![Magento](https://img.shields.io/badge/Magento-2.4.6%20–%202.4.6--p15-EE672F?logo=magento&logoColor=white)](#requirements)
[![PHP](https://img.shields.io/badge/PHP-8.1+-777BB4?logo=php&logoColor=white)](#requirements)
[![License: MIT](https://img.shields.io/badge/License-MIT-2ea44f)](LICENSE)
[![i18n](https://img.shields.io/badge/i18n-en%20·%20ro%20·%20fr%20·%20de%20·%20it-0a7bbb)](#features)

[What it does](#what-it-does) · [Requirements](#requirements) · [Install](#install) · [Features](#features) · [Configuration](#configuration) · [Documentation](https://github.com/smcstylus/magento2-geoip-redirect#readme)

<br>

<a href="media/readme/rules.png"><img src="media/readme/rules.png" alt="Country-to-subdomain redirect rules in Magento admin" width="900"></a>

<sub>Native Magento configuration with a neutral example domain.</sub>

</div>

---

## What it does

<table>
<tr>
<td width="33%" valign="top">

### 🌍 Country routing
Map a two-letter country code to a regional subdomain, with an optional `*` fallback.

</td>
<td width="33%" valign="top">

### 🧭 Independent lookup
Resolve public IPv4/IPv6 addresses using a local MaxMind country database. Optional trusted Cloudflare
country headers.

</td>
<td width="33%" valign="top">

### 🔄 MMDB management
Queue a manual refresh or schedule daily, weekly or monthly downloads directly from MaxMind.

</td>
</tr>
<tr>
<td valign="top">

### 🛡️ Safe storefront
HTTP 302, preserved path/query string, root-host matching, no redirect loops, protected checkout/API
routes.

</td>
<td valign="top">

### 📊 Statistics
Daily aggregated country, destination and outcome counters, with 90-day retention and no visitor
identifiers.

</td>
<td valign="top">

### 🗣️ Five languages
Admin text in English, Romanian, French, German and Italian, on native Magento forms.

</td>
</tr>
</table>

## Requirements

- Magento Open Source / Adobe Commerce 2.4.6 (tested up to 2.4.6-p15)
- PHP 8.1+ with cURL and zlib, and `geoip2/geoip2` (Composer dependency)
- [SMCstylus Main Core](https://github.com/smcstylus/magento2-main-core) 1.8.4+ for shared admin pages and navigation
- A GeoLite2-Country or GeoIP2-Country MMDB for local lookups. Databases are not bundled.
- Your own MaxMind account ID/license key and functioning Magento cron for downloads
- If a CDN or Varnish serves the source domain directly, bypass its full-page cache on that hostname. Regional
  domains may retain their page caches.

## Install

### Prerequisites

A working Magento installation with Composer, run from the Magento root as the filesystem owner. Install
[SMCstylus Main Core](https://github.com/smcstylus/magento2-main-core) first, in `app/code/SMCstylus/MainCore`.
Disable any previous country-redirect module before enabling redirects here.

### Installation

Place this module in `app/code/SMCstylus/GeoIPRedirect`. Install the geolocation dependency if the Magento project
does not already provide it:

```sh
composer require geoip2/geoip2:^2.13
bin/magento module:enable SMCstylus_MainCore SMCstylus_GeoIPRedirect
bin/magento setup:upgrade --keep-generated
bin/magento cache:clean config layout block_html full_page
```

Follow the normal DI/static deployment procedure for a production-mode installation.

On first installation, existing global `georedirect` country-map settings are imported if present. Existing
new-module values and the old configuration remain intact. Obsolete redirect-cookie fields are not imported.

### First run

Open **SMCstylus Tools → GeoIP Redirect**:

1. **GeoIP Source**: choose MaxMind and set a path below Magento `var` ending in `.mmdb`. The default is
   `var/smcstylus/geoip/GeoLite2-Country.mmdb`.
2. To download a database, save your MaxMind account ID and license key. Both are encrypted and masked. Choose an
   automatic update frequency if desired.
3. **MaxMind Database**: queue a secure refresh. Magento cron checks the queue every five minutes.
4. **Redirect Rules**: set a source domain such as `example.com`, add rows (`RO → ro`, `DE → de`, `* → en`) and
   enable redirects.
5. Test an address using **Test saved settings**, then verify the storefront and **Statistics**.

### Update

Replace the module source, run `setup:upgrade --keep-generated` and clean the relevant Magento caches. Existing
settings and statistics remain stored in Magento.

## Features

### GeoIP source

<a href="media/readme/source.png"><img src="media/readme/source.png" alt="Choose the provider, trusted proxies, cache and MaxMind credentials." width="900"></a>

<sub>Choose the provider, trusted proxies, cache and MaxMind credentials.</sub>

Choose local MaxMind or Cloudflare country headers, with optional MaxMind fallback. The module has no dependency on
an external GeoIP administration platform. Trusted proxy IPs/CIDRs determine whether forwarded client-IP headers can
be used. Cloudflare country headers are accepted only from a trusted peer; that proxy must strip forged headers from
clients. Leave the list empty when the web server already exposes the correct client in `REMOTE_ADDR`.

Lookups use Magento cache, keyed by a hash rather than a readable visitor IP. The TTL defaults to one hour; zero
disables caching. A changed MMDB modification time changes lookup cache keys. Provider failures are cached for at
most 30 seconds. Rule changes do not wait for lookup cache expiry.

### Redirect rules

A request to `https://example.com/product?color=red` from Romania becomes
`https://ro.example.com/product?color=red`. The exact source hostname and its `www.` variant are eligible; regional
subdomains are left alone. Every eligible visit is evaluated, with no redirect cookie.

A `*` rule matches other countries and unknown locations, including private IPs used in local development. A
missing, corrupt or unavailable provider keeps the current page available instead of applying the wildcard.
Redirect responses use `302` and `private, no-store` headers.

Only GET/HEAD storefront requests are eligible. POST, AJAX, checkout, customer account, API, admin, asset and
store-switching routes are excluded. Add more path prefixes and optionally skip crawler user agents. These are
global hostname settings, rather than conflicting store-view rules.

### MaxMind database

<a href="media/readme/mmdb.png"><img src="media/readme/mmdb.png" alt="Inspect the installed database and queue a validated update." width="900"></a>

<sub>Inspect the installed database and queue a validated update.</sub>

Shows availability, size, file update/build times, age warnings and the latest refresh status. Downloads run in
cron, not in a browser request. The fixed MaxMind endpoint uses HTTPS and Basic authentication; credentials are not
placed in URLs or forwarded to the download redirect host.

Updates are locked against concurrent execution. Downloads and decompression have size bounds, only the expected
regular MMDB file is read from the archive, and a validated candidate replaces the previous file atomically.
Magento's disabled `phar://` wrapper remains disabled. Failures preserve the previous database and scheduled jobs
retry after one hour.

### Statistics

<a href="media/readme/statistics.png"><img src="media/readme/statistics.png" alt="Daily request counters grouped by country, destination and outcome." width="900"></a>

<sub>Daily request counters grouped by country, destination and outcome.</sub>

Choose today, the last 7, 30 or 90 days. View evaluated requests, redirects, unmatched rules and provider failures,
grouped by country and destination. Dates use UTC. Excluded requests are not counted. These are request counters,
not unique visitors; a page served entirely by an external cache cannot be counted by PHP.

The table stores no IPs, full URLs or tracking cookies. Daily cleanup retains 90 days. Turning statistics off stops
new counters without deleting existing history immediately.

### Administration

Both configuration sections use native Magento forms. MMDB refresh and lookup tests require POST, an admin form key
and the relevant ACL permission. Help/About use the shared Main Core templates. Admin text is available in English,
Romanian, French, German and Italian.

## Configuration

| Setting | Default |
| --- | --- |
| Redirects | Disabled on a fresh installation |
| Provider / fallback | MaxMind / none |
| Lookup cache | 3600 seconds |
| Trusted proxies | Empty |
| Automatic MMDB downloads | Off |
| Statistics / error logging | On / off |
| Skip crawlers | On |

Secrets are marked sensitive for Magento configuration export. Do not commit `app/etc/env.php`, MMDB files or
credentials.

## Uninstall

Disable `SMCstylus_GeoIPRedirect`, then remove its source during a controlled deployment. Configuration under
`smc_geoip_source` and `smc_geoip_redirect`, the `smc_geoip_daily` table, the `smc_geoip_mmdb_update` flag and the
MMDB file may remain. Back up data before explicitly removing it. Never remove a shared MMDB needed by another
application. Re-enable a previous redirect module only if it is intentionally replacing this one.

## Where things are

- Admin: **SMCstylus Tools → GeoIP Redirect** (GeoIP Source, Redirect Rules, MaxMind Database, Statistics, Help, About)
- Configuration paths: `smc_geoip_source/*`, `smc_geoip_redirect/*`
- Statistics table: `smc_geoip_daily`
- Default database: `var/smcstylus/geoip/GeoLite2-Country.mmdb`

## Links

- [Repository](https://github.com/smcstylus/magento2-geoip-redirect)
- [Documentation](https://github.com/smcstylus/magento2-geoip-redirect#readme)
- [Changelog](https://github.com/smcstylus/magento2-geoip-redirect/blob/main/CHANGELOG.md)
- [Issues](https://github.com/smcstylus/magento2-geoip-redirect/issues)
- [MaxMind database updates](https://dev.maxmind.com/geoip/updating-databases/)

## License

[MIT](LICENSE) © Mihai Calin Simion · [simion.mihai.calin@gmail.com](mailto:simion.mihai.calin@gmail.com) · [smcstylus.com](https://smcstylus.com) · [github.com/smcstylus](https://github.com/smcstylus)

MaxMind databases have their own terms and are not distributed with this module.
