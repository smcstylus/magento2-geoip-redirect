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
namespace SMCstylus\GeoIPRedirect\Setup\Patch\Data;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Setup\Patch\DataPatchInterface;

class ImportCountryMap implements DataPatchInterface
{
    public function __construct(private readonly ResourceConnection $resource) {}

    public function apply()
    {
        $db = $this->resource->getConnection();
        $table = $this->resource->getTableName('core_config_data');
        $mapping = [
            'georedirect/general/enabled' => 'smc_geoip_redirect/general/enabled',
            'georedirect/general/default_domain' => 'smc_geoip_redirect/general/domain',
            'georedirect/general/country_map' => 'smc_geoip_redirect/general/rules',
            'georedirect/general/mmdb_path' => 'smc_geoip_source/maxmind/path',
            'georedirect/exclusions/excluded_paths' => 'smc_geoip_redirect/exclusions/paths',
        ];
        $rows = $db->fetchAll($db->select()->from($table)->where('scope = ?', 'default')->where('scope_id = ?', 0)->where('path IN (?)', array_keys($mapping)));
        $db->beginTransaction();
        try {
            foreach ($rows as $row) {
                $path = $mapping[$row['path']];
                if ($db->fetchOne($db->select()->from($table, 'config_id')->where('scope = ?', 'default')->where('scope_id = ?', 0)->where('path = ?', $path))) {
                    continue;
                }
                $value = $row['value'];
                if ($row['path'] === 'georedirect/general/country_map') {
                    $map = json_decode((string)$value, true);
                    if (!is_array($map)) {
                        continue;
                    }
                    $rules = [];
                    foreach ($map as $country => $subdomain) {
                        if (!is_string($subdomain)) {
                            continue;
                        }
                        $rules['rule_' . count($rules)] = ['country' => strtoupper((string)$country), 'subdomain' => $subdomain];
                    }
                    $value = json_encode($rules);
                }
                $db->insert($table, ['scope' => 'default', 'scope_id' => 0, 'path' => $path, 'value' => $value]);
            }
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
        return $this;
    }

    public static function getDependencies(): array { return []; }
    public function getAliases(): array { return []; }
}
