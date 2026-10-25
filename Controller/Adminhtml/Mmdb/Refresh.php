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
namespace SMCstylus\GeoIPRedirect\Controller\Adminhtml\Mmdb;

use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;
use SMCstylus\GeoIPRedirect\Model\MmdbUpdater;

class Refresh extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_GeoIPRedirect::mmdb';

    public function __construct(Action\Context $context, private readonly MmdbUpdater $updater) { parent::__construct($context); }

    public function execute()
    {
        try {
            $this->updater->enqueue();
            $this->messageManager->addSuccessMessage(__('MMDB refresh queued. Magento cron will process it within five minutes.'));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Throwable) {
            $this->messageManager->addErrorMessage(__('Could not queue the MMDB refresh. Check Magento cron and database connectivity.'));
        }
        return $this->resultRedirectFactory->create()->setPath('smcgeoipredirect/mmdb/index');
    }
}
