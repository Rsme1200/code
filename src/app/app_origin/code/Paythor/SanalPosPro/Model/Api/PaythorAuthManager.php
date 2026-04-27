<?php
/**
 * File: app/code/Paythor/SanalPosPro/Model/Api/PaythorAuthManager.php
 *
 * Handles the Paythor login workflow:
 *   1) Sign in with merchant email/password
 *   2) Verify OTP (dev environments use a fixed code)
 *   3) Ensure the configured app is installed for the merchant
 *   4) Fetch API keys (public + secret)
 *   5) Persist them encrypted into core_config_data so subsequent
 *      requests can be signed without re-running the login flow.
 */
declare(strict_types=1);

namespace Paythor\SanalPosPro\Model\Api;

use Eticsoft\PaythorClient\Models\App\Install;
use Eticsoft\PaythorClient\Models\Auth\OtpVerify;
use Eticsoft\PaythorClient\Models\Auth\SignIn;
use Eticsoft\PaythorClient\PaythorClient;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Paythor\SanalPosPro\Model\Config\PaymentConfig;
use Psr\Log\LoggerInterface;

class PaythorAuthManager
{
    public function __construct(
        private readonly PaymentConfig $config,
        private readonly WriterInterface $configWriter,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly EncryptorInterface $encryptor,
        private readonly StoreManagerInterface $storeManager,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Returns ['public' => ..., 'secret' => ...]. Triggers the login workflow
     * automatically if either value is missing from configuration.
     *
     * @throws \RuntimeException when credentials cannot be obtained.
     */
    public function getCredentials(?int $storeId = null): array
    {
        $public = $this->config->getApiKey($storeId);
        $secret = $this->config->getApiSecret($storeId);

        if ($public !== '' && $secret !== '') {
            return ['public' => $public, 'secret' => $secret];
        }

        $email    = $this->config->getMerchantEmail($storeId);
        $password = $this->config->getMerchantPassword($storeId);

        if ($email === '' || $password === '') {
            throw new \RuntimeException(
                'Paythor merchant email/password is not configured. '
                . 'Set them under Stores > Configuration > Sales > Payment Methods > Paythor SanalPos Pro.'
            );
        }

        $keys = $this->performLogin($storeId, $email, $password);
        $this->persistCredentials($storeId, $keys['public'], $keys['secret']);

        return $keys;
    }

    /**
     * Wipes stored API keys so the next call re-runs the login workflow.
     */
    public function clearStoredCredentials(?int $storeId = null): void
    {
        $scope    = $storeId ? ScopeInterface::SCOPE_STORES : ScopeConfigInterface::SCOPE_TYPE_DEFAULT;
        $scopeId  = $storeId ?? 0;

        $this->configWriter->delete(PaymentConfig::XML_PATH_API_KEY, $scope, $scopeId);
        $this->configWriter->delete(PaymentConfig::XML_PATH_API_SECRET, $scope, $scopeId);
    }

    /**
     * Runs SignIn -> OTP verify -> ensure app installed -> getApiKeys.
     *
     * @return array{public:string, secret:string}
     */
    private function performLogin(?int $storeId, string $email, string $password): array
    {
        $client = new PaythorClient([
            'base_url'   => $this->config->getApiEndpoint($storeId),
            'program_id' => $this->config->getProgramId($storeId) ?: 1,
            'app_id'     => $this->config->getAppId($storeId) ?: 1,
        ]);

        $appId     = $client->getAppId();
        $programId = $client->getProgramId();
        $storeUrl  = (string)$this->storeManager->getStore($storeId)->getBaseUrl();

        // 1) Sign in
        $signIn = (new SignIn())
            ->setEmail($email)
            ->setPassword($password)
            ->setProgramId($programId)
            ->setAppId($appId)
            ->setStoreUrl($storeUrl)
            ->setStoreStage('development');

        $signInResponse = $client->auth()->signIn($signIn);
        $this->assertSuccess($signInResponse, 'Paythor sign in failed');

        $token = (string)($signInResponse['data']['token_string'] ?? '');
        if ($token === '') {
            throw new \RuntimeException('Paythor sign in returned no token.');
        }
        $client->setToken($token);

        // 2) OTP verify
        $otpResponse = $client->auth()->otpVerify(
            (new OtpVerify())
                ->setTarget($email)
                ->setOtp($this->config->getOtpCode($storeId) ?: '123456')
        );
        $this->assertSuccess($otpResponse, 'Paythor OTP verification failed');

        // 3) Ensure app is installed
        $myApp = $this->findInstalledApp($client, $appId);
        if ($myApp === null) {
            $install = (new Install())
                ->setAppStage('development')
                ->setParams([
                    'app_id'     => $appId,
                    'program_id' => $programId,
                ]);
            $installResponse = $client->app()->install($appId, $install);
            $this->assertSuccess($installResponse, 'Paythor app installation failed');

            $myApp = $this->findInstalledApp($client, $appId);
        }

        if ($myApp === null || empty($myApp['id'])) {
            throw new \RuntimeException('Paythor app could not be located after install.');
        }

        // 4) Fetch API keys
        $apiKeys = $client->app()->getApiKeys((int)$myApp['id']);
        $this->assertSuccess($apiKeys, 'Paythor API keys retrieval failed');

        $public = (string)($apiKeys['data']['public_key'] ?? $apiKeys['data']['public'] ?? '');
        $secret = (string)($apiKeys['data']['secret_key'] ?? $apiKeys['data']['private_key'] ?? $apiKeys['data']['secret'] ?? '');

        if ($public === '' || $secret === '') {
            $this->logger->error('Paythor getApiKeys returned no usable keys', [
                'response' => $apiKeys,
            ]);
            throw new \RuntimeException('Paythor returned empty API keys.');
        }

        return ['public' => $public, 'secret' => $secret];
    }

    /**
     * Persists API keys (secret encrypted) into core_config_data.
     */
    private function persistCredentials(?int $storeId, string $public, string $secret): void
    {
        $scope   = $storeId ? ScopeInterface::SCOPE_STORES : ScopeConfigInterface::SCOPE_TYPE_DEFAULT;
        $scopeId = $storeId ?? 0;

        $this->configWriter->save(PaymentConfig::XML_PATH_API_KEY, $public, $scope, $scopeId);
        $this->configWriter->save(
            PaymentConfig::XML_PATH_API_SECRET,
            $this->encryptor->encrypt($secret),
            $scope,
            $scopeId
        );
    }

    private function findInstalledApp(PaythorClient $client, int $appId): ?array
    {
        $apps = $client->app()->listMy();
        $code = (int)($apps['status_code'] ?? 0);
        if ($code !== 200 && $code !== 201) {
            return null;
        }

        foreach ((array)($apps['data'] ?? []) as $app) {
            if ((int)($app['app_id'] ?? 0) === $appId) {
                return $app;
            }
        }
        return null;
    }

    private function assertSuccess(?array $response, string $errorPrefix): void
    {
        $code = (int)($response['status_code'] ?? 0);
        if ($code === 200 || $code === 201) {
            return;
        }
        $msg = (string)($response['message'] ?? 'Unknown error');
        throw new \RuntimeException($errorPrefix . ': ' . $msg);
    }
}
