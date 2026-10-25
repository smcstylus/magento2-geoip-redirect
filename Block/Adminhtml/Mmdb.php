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
namespace SMCstylus\GeoIPRedirect\Block\Adminhtml;

class Mmdb extends \Magento\Backend\Block\Template
{
    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        private readonly \SMCstylus\GeoIPRedirect\Model\MmdbUpdater $updater,
        array $data = []
    ) { parent::__construct($context, $data); }

    public function status(): array { return $this->updater->status(); }
    public function job(): array { return $this->updater->state(); }
}
