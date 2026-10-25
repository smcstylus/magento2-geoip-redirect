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
namespace SMCstylus\GeoIPRedirect\Model\Config\Source;
class Frequency implements \Magento\Framework\Data\OptionSourceInterface
{
    public function toOptionArray(): array { return [['value' => 'off', 'label' => __('Off')], ['value' => 'daily', 'label' => __('Daily')], ['value' => 'weekly', 'label' => __('Weekly')], ['value' => 'monthly', 'label' => __('Monthly')]]; }
}
