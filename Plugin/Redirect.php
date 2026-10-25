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

namespace SMCstylus\GeoIPRedirect\Plugin;

use Magento\Framework\App\FrontControllerInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Response\Http as Response;
use SMCstylus\GeoIPRedirect\Model\{Config, Policy, Resolver, Statistics};

class Redirect
{
    public function __construct(
        private readonly Config $config,
        private readonly Resolver $resolver,
        private readonly Statistics $statistics,
        private readonly Response $response
    ) {}

    public function aroundDispatch(FrontControllerInterface $subject, callable $proceed, RequestInterface $request)
    {
        if (!$request instanceof Http || !$this->config->enabled()) {
            return $proceed($request);
        }
        $domain = $this->config->get('redirect/general/domain');
        $uri = $request->getRequestUri();
        $excluded = array_merge(['/checkout', '/customer', '/rest', '/graphql', '/admin', '/static', '/media', '/pub/', '/stores/store/'], $this->config->lines('redirect/exclusions/paths'));
        if (!Policy::eligible($request->getHttpHost(), $domain, $request->getMethod(), $uri, $request->isAjax(), (string)$request->getServer('HTTP_USER_AGENT'), $this->config->enabled('redirect/exclusions/bots'), $excluded)) {
            return $proceed($request);
        }
        $ip = Policy::clientIp((string)$request->getServer('REMOTE_ADDR'), (string)$request->getServer('HTTP_X_FORWARDED_FOR'), $this->config->lines('source/general/trusted_proxies'));
        $trusted = $this->config->lines('source/general/trusted_proxies');
        $country = $trusted && \Symfony\Component\HttpFoundation\IpUtils::checkIp((string)$request->getServer('REMOTE_ADDR'), $trusted)
            ? strtoupper((string)$request->getServer('HTTP_CF_IPCOUNTRY')) : '';
        $lookup = $this->resolver->lookup($ip, $country);
        $target = $lookup['ok'] ? Policy::target($lookup['country'], $this->config->rules(), $domain, $request->getScheme(), $uri) : null;
        $outcome = !$lookup['ok'] ? 'unavailable' : ($target === null ? 'no_match' : 'redirect');
        $this->statistics->record($lookup['country'], $target ? (string)parse_url($target, PHP_URL_HOST) : '', $outcome);
        if ($target === null) {
            return $proceed($request);
        }
        $this->response->setHeader('Cache-Control', 'private, no-store, no-cache, must-revalidate, max-age=0', true);
        $this->response->setHeader('Pragma', 'no-cache', true);
        $this->response->setHeader('Expires', 'Thu, 01 Jan 1970 00:00:00 GMT', true);
        $this->response->setRedirect($target, 302);
        return $this->response;
    }
}
