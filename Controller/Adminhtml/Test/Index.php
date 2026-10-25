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
namespace SMCstylus\GeoIPRedirect\Controller\Adminhtml\Test;

use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpPostActionInterface;
use SMCstylus\GeoIPRedirect\Model\{Config, Policy, Resolver};

class Index extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_GeoIPRedirect::source';

    public function __construct(Action\Context $context, private readonly Resolver $resolver, private readonly Config $config)
    {
        parent::__construct($context);
    }

    public function execute()
    {
        $ip = $this->getRequest()->getPost('geoip_test_ip');
        if (!is_string($ip) || !filter_var($ip, FILTER_VALIDATE_IP)) {
            $this->messageManager->addErrorMessage(__('Enter a valid IPv4 or IPv6 address.'));
        } else {
            $result = $this->resolver->lookup($ip, '', false);
            if (!$result['ok']) {
                $this->messageManager->addErrorMessage(__($result['error']));
            } else {
                $target = Policy::target($result['country'], $this->config->rules(), $this->config->get('redirect/general/domain'), 'https', '/');
                $this->messageManager->addSuccessMessage(__('Country: %1. Provider: %2. Matching destination: %3.', $result['country'] ?: __('Unknown'), $result['provider'], $target ?: __('No redirect')));
            }
        }
        return $this->resultRedirectFactory->create()->setPath('adminhtml/system_config/edit', ['section' => 'smc_geoip_source']);
    }
}
