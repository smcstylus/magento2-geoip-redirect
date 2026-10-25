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

namespace SMCstylus\GeoIPRedirect\Block\Adminhtml\Config;

class Test extends \Magento\Config\Block\System\Config\Form\Field
{
    protected function _getElementHtml(\Magento\Framework\Data\Form\Element\AbstractElement $element)
    {
        return '<input type="text" name="geoip_test_ip" aria-label="' . $this->escapeHtmlAttr(__('IP address')) . '" value="8.8.8.8" style="width:180px"> '
            . '<button type="submit" class="action-default" formnovalidate formaction="' . $this->escapeUrl($this->getUrl('smcgeoipredirect/test/index')) . '">'
            . $this->escapeHtml(__('Test saved settings')) . '</button>';
    }
}
