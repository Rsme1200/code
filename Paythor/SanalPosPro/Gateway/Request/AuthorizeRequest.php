<?php
declare(strict_types=1);

namespace Paythor\SanalPosPro\Gateway\Request;

use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Payment\Gateway\Helper\SubjectReader;
use Magento\Payment\Gateway\Request\BuilderInterface;

/**
 * Core authorization fields for the order-based authorize command.
 * Consumed by PaythorSanalPosProAuthorizeBuilderComposite in di.xml.
 */
class AuthorizeRequest implements BuilderInterface
{
    public function __construct(
        private readonly RemoteAddress $remoteAddress
    ) {
    }

    public function build(array $buildSubject): array
    {
        $paymentDO = SubjectReader::readPayment($buildSubject);
        $order     = $paymentDO->getOrder();

        $amount   = number_format((float)SubjectReader::readAmount($buildSubject), 2, '.', '');
        $currency = (string)($order->getCurrencyCode() ?: 'TRY');
        $storeId  = (int)$order->getStoreId();

        return [
            'store_id'           => $storeId,
            'amount'             => $amount,
            'currency'           => $currency,
            'method'             => 'creditcard',
            'merchant_reference' => (string)$order->getOrderIncrementId(),
            'callback_url'       => (string)($buildSubject['callback_url'] ?? ''),
            'remote_ip'          => $this->remoteAddress->getRemoteAddress() ?: '127.0.0.1',
        ];
    }
}
