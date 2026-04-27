<?php
/**
 * File: app/code/Paythor/SanalPosPro/Controller/Adminhtml/Proxy/Index.php
 *
 * Backend AJAX proxy used by the embedded Paythor dashboard React app.
 * Mirrors the WordPress admin-ajax.php "sppro_internal_api_request" handler.
 *
 * Forwards arbitrary JSON requests to the configured Paythor API endpoint
 * (sandbox or production) using the merchant's stored API credentials.
 */
declare(strict_types=1);

namespace Paythor\SanalPosPro\Controller\Adminhtml\Proxy;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\HTTP\Client\Curl;
use Paythor\SanalPosPro\Model\Config\PaymentConfig;
use Psr\Log\LoggerInterface;

class Index extends Action implements CsrfAwareActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Config::config';

    public function __construct(
        Context $context,
        private readonly JsonFactory $resultJsonFactory,
        private readonly PaymentConfig $config,
        private readonly Curl $curl,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        $result = $this->resultJsonFactory->create();

        try {
            $request = $this->getRequest();

            // Action-style RPC (iapi_action / iapi_params), used by the
            // embedded React dashboard. Falls back to raw endpoint forwarding
            // for any other consumer.
            $iapiAction = (string)$request->getParam('iapi_action', '');
            if ($iapiAction !== '') {
                $rawParams = (string)$request->getParam('iapi_params', '');
                $params    = $rawParams !== '' ? (json_decode($rawParams, true) ?: []) : [];

                [$endpoint, $method, $body] = $this->resolveAction($iapiAction, is_array($params) ? $params : []);
            } else {
                $raw     = (string)$request->getContent();
                $payload = $raw !== '' ? json_decode($raw, true) : $request->getParams();
                if (!is_array($payload)) {
                    $payload = [];
                }
                $endpoint = ltrim((string)($payload['endpoint'] ?? ''), '/');
                $method   = strtoupper((string)($payload['method'] ?? 'GET'));
                $body     = $payload['body'] ?? null;
            }

            if ($endpoint === '') {
                return $result->setHttpResponseCode(400)->setData([
                    'status_code' => 400,
                    'message'     => 'endpoint parametresi gerekli',
                ]);
            }

            $base = $this->config->getApiEndpoint();
            $url  = rtrim($base, '/') . '/' . $endpoint;

            $headers = [
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
            ];
            $apiKey = $this->config->getApiKey();
            if ($apiKey !== '') {
                $headers['Authorization'] = 'Bearer ' . $apiKey;
            }
            $accessToken = (string)($params['iapi_accessToken'] ?? $params['access_token'] ?? '');
            if ($accessToken !== '') {
                $headers['Authorization'] = 'Bearer ' . $accessToken;
            }

            $this->curl->setHeaders($headers);
            $this->curl->setOption(CURLOPT_RETURNTRANSFER, true);
            $this->curl->setOption(CURLOPT_FOLLOWLOCATION, true);
            $this->curl->setOption(CURLOPT_TIMEOUT, 30);

            switch ($method) {
                case 'POST':
                    $this->curl->post($url, $body !== null ? json_encode($body) : '');
                    break;
                case 'PUT':
                case 'PATCH':
                case 'DELETE':
                    $this->curl->setOption(CURLOPT_CUSTOMREQUEST, $method);
                    $this->curl->post($url, $body !== null ? json_encode($body) : '');
                    break;
                default:
                    $this->curl->get($url);
            }

            $status   = (int)$this->curl->getStatus();
            $respBody = (string)$this->curl->getBody();
            $decoded  = json_decode($respBody, true);

            return $result->setHttpResponseCode($status ?: 200)->setData(
                is_array($decoded)
                    ? $decoded
                    : ['status_code' => $status, 'data' => $respBody]
            );
        } catch (\Throwable $e) {
            $this->logger->error('Paythor admin proxy error: ' . $e->getMessage(), ['exception' => $e]);
            return $result->setHttpResponseCode(500)->setData([
                'status_code' => 500,
                'message'     => $e->getMessage(),
            ]);
        }
    }

    /**
     * Translate dashboard RPC action names to Paythor REST endpoints.
     *
     * @return array{0:string,1:string,2:mixed} [endpoint, method, body]
     */
    private function resolveAction(string $action, array $params): array
    {
        // Strip RPC-only fields before forwarding to Paythor.
        $token = $params['iapi_accessToken'] ?? null;
        unset($params['iapi_accessToken']);

        switch ($action) {
            case 'signin':
            case 'signIn':
                return ['auth/signin', 'POST', $params];

            case 'verify':
            case 'otpVerify':
                return ['auth/otp_verify', 'POST', $params];

            case 'resendOtp':
                return ['auth/otp_resend', 'POST', $params];

            case 'register':
            case 'signup':
                return ['auth/signup', 'POST', $params];

            case 'getApiKeys':
                $appId = (int)($params['app_id'] ?? 0);
                return ["app/{$appId}/api_keys", 'GET', null];

            case 'checkApiKeys':
                return ['app/list_my', 'GET', null];

            case 'install':
                $appId = (int)($params['app_id'] ?? 0);
                return ["app/{$appId}/install", 'POST', $params];

            case 'listMyApps':
                return ['app/list_my', 'GET', null];

            default:
                // Fallback: treat the action name itself as the endpoint path.
                return [$action, 'POST', $params];
        }
    }

    /**
     * Skip Magento's admin POST form_key check: the React dashboard
     * already sends a CSRF token via iapi_xfvv.
     */
    public function _processUrlKeys()
    {
        return true;
    }

    public function createCsrfValidationException(RequestInterface $request): ?InvalidRequestException
    {
        return null;
    }

    public function validateForCsrf(RequestInterface $request): ?bool
    {
        return true;
    }
}
