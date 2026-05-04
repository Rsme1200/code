<?php
declare(strict_types=1);

namespace Paythor\SanalPosPro\Gateway\Config;

use Magento\Payment\Gateway\Config\Config as GatewayConfig;

/**
 * Gateway-layer config reader for paythor_sanalpospro.
 *
 * Wraps Magento\Payment\Gateway\Config\Config (bound to our method code via
 * the PaythorSanalPosProGatewayConfig virtual type in di.xml) and exposes
 * typed accessors consumed by Gateway Commands, Validators, and Builders.
 *
 * Write operations (saveCredentials, saveAppId, etc.) remain in
 * Model\Config\PaymentConfig, which owns the admin-connect flow.
 */
class Config
{
    public const METHOD_CODE    = 'paythor_sanalpospro';
    public const PROGRAM_ID     = 1;
    public const MAGENTO_APP_ID = 105;
    public const API_BASE_URL   = 'https://live-api.sanalpospro.com';

    public const KEY_ACTIVE          = 'active';
    public const KEY_TITLE           = 'title';
    public const KEY_PUBLIC_KEY      = 'public_key';
    public const KEY_PRIVATE_KEY     = 'private_key';
    public const KEY_SANDBOX_MODE    = 'sandbox_mode';
    public const KEY_DEBUG           = 'debug';
    public const KEY_APP_ID          = 'app_id';
    public const KEY_APP_INSTANCE_ID = 'app_instance_id';
    public const KEY_PAYMENT_ACTION  = 'payment_action';
    public const KEY_ORDER_STATUS    = 'order_status';

    public function __construct(
        private readonly GatewayConfig $config
    ) {
    }

    public function isActive(?int $storeId = null): bool
    {
        return (bool)$this->config->getValue(self::KEY_ACTIVE, $storeId);
    }

    public function getTitle(?int $storeId = null): string
    {
        return (string)$this->config->getValue(self::KEY_TITLE, $storeId);
    }

    public function getPublicKey(?int $storeId = null): string
    {
        return trim((string)$this->config->getValue(self::KEY_PUBLIC_KEY, $storeId));
    }

    public function getPrivateKey(?int $storeId = null): string
    {
        return trim((string)$this->config->getValue(self::KEY_PRIVATE_KEY, $storeId));
    }

    public function isSandboxMode(?int $storeId = null): bool
    {
        return (bool)$this->config->getValue(self::KEY_SANDBOX_MODE, $storeId);
    }

    public function isDebugEnabled(?int $storeId = null): bool
    {
        return (bool)$this->config->getValue(self::KEY_DEBUG, $storeId);
    }

    public function getAppId(?int $storeId = null): int
    {
        $value = (int)$this->config->getValue(self::KEY_APP_ID, $storeId);
        return $value > 0 ? $value : self::MAGENTO_APP_ID;
    }

    public function getAppInstanceId(?int $storeId = null): int
    {
        return (int)$this->config->getValue(self::KEY_APP_INSTANCE_ID, $storeId);
    }

    public function getPaymentAction(?int $storeId = null): string
    {
        return (string)$this->config->getValue(self::KEY_PAYMENT_ACTION, $storeId);
    }

    public function getNewOrderStatus(?int $storeId = null): string
    {
        return (string)$this->config->getValue(self::KEY_ORDER_STATUS, $storeId);
    }

    public function isConnected(?int $storeId = null): bool
    {
        return $this->getPublicKey($storeId) !== ''
            && $this->getPrivateKey($storeId) !== '';
    }

    public function isOperational(?int $storeId = null): bool
    {
        return $this->isActive($storeId) && $this->isConnected($storeId);
    }
}
