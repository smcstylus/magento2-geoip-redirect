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

class Rules extends \Magento\Config\Block\System\Config\Form\Field\FieldArray\AbstractFieldArray
{
    protected function _prepareToRender()
    {
        $this->addColumn('country', ['label' => __('Country (ISO code or *)'), 'class' => 'required-entry', 'style' => 'width:170px']);
        $this->addColumn('subdomain', ['label' => __('Subdomain'), 'class' => 'required-entry', 'style' => 'width:200px']);
        $this->_addAfter = false;
        $this->_addButtonLabel = __('Add country rule');
    }
}
