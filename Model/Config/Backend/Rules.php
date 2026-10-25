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

use Magento\Config\Model\Config\Backend\Serialized\ArraySerialized;
use Magento\Framework\Exception\LocalizedException;
use SMCstylus\GeoIPRedirect\Model\Policy;

class Rules extends ArraySerialized
{
    protected function _afterLoad()
    {
        parent::_afterLoad();
        $rows = $this->getValue();
        if (is_array($rows)) {
            $normalized = [];
            foreach (array_values($rows) as $index => $row) {
                $normalized['rule_' . $index] = $row;
            }
            // Magento's field-array JavaScript requires CSS-safe row IDs.
            $this->setValue($normalized);
        }
    }

    public function beforeSave()
    {
        $rows = $this->getValue();
        if ($rows === null || $rows === '') {
            $rows = [];
        }
        if (!is_array($rows)) {
            throw new LocalizedException(__('Each rule requires a country and a subdomain.'));
        }
        unset($rows['__empty']);
        $seen = [];
        foreach ($rows as &$row) {
            if (!is_array($row) || !is_string($row['country'] ?? null) || !is_string($row['subdomain'] ?? null)) {
                throw new LocalizedException(__('Each rule requires a country and a subdomain.'));
            }
            $row = ['country' => strtoupper(trim($row['country'])), 'subdomain' => strtolower(trim($row['subdomain']))];
            if (($row['country'] !== '*' && !Policy::country($row['country'])) || !Policy::subdomain($row['subdomain'])) {
                throw new LocalizedException(__('Use a two-letter country code or *, and a valid subdomain label.'));
            }
            if (isset($seen[$row['country']])) {
                throw new LocalizedException(__('A country can appear only once in the rules.'));
            }
            $seen[$row['country']] = true;
        }
        unset($row);
        $this->setValue($rows);
        return parent::beforeSave();
    }
}
