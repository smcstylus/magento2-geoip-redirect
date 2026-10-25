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

use Magento\Framework\App\ResourceConnection;

class Statistics
{
    public function __construct(private readonly ResourceConnection $resource, private readonly Config $config) {}

    public function record(string $country, string $destination, string $outcome): void
    {
        if (!$this->config->enabled('redirect/general/statistics')) {
            return;
        }
        try {
            $this->resource->getConnection()->insertOnDuplicate($this->resource->getTableName('smc_geoip_daily'), [
                'day' => gmdate('Y-m-d'), 'country' => $country ?: '--', 'destination' => $destination,
                'outcome' => $outcome, 'hits' => 1,
            ], ['hits' => new \Zend_Db_Expr('hits + 1')]);
        } catch (\Throwable) {
            // Statistics must never prevent a storefront request.
        }
    }

    public function report(int $days = 30): array
    {
        $db = $this->resource->getConnection();
        $table = $this->resource->getTableName('smc_geoip_daily');
        $select = $db->select()->from($table, ['country', 'destination', 'outcome', 'hits' => 'SUM(hits)'])
            ->where('day >= ?', gmdate('Y-m-d', strtotime('-' . (max(1, min(90, $days)) - 1) . ' days')))
            ->group(['country', 'destination', 'outcome'])->order('hits DESC');
        return $db->fetchAll($select);
    }

    public function prune(): void
    {
        $this->resource->getConnection()->delete($this->resource->getTableName('smc_geoip_daily'), ['day < ?' => gmdate('Y-m-d', strtotime('-89 days'))]);
    }
}
