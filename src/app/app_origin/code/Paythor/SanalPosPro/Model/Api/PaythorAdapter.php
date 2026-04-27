<?php
/**
 * File: app/code/Paythor/SanalPosPro/Model/Api/PaythorAdapter.php
 *
 * Thin SDK adapter. Bridges Magento's DI/config world to the pure-PHP
 * Eticsoft\Sanalpospro SDK that lives under vendor/Eticsoft/Sanalpospro.
 *
 *  - Constructor injection only (NO ObjectManager).
 *  - Reads config exclusively through PaymentConfig (which itself
 *    wraps ScopeConfigInterface + EncryptorInterface).
 *  - Returns a normalized DTO array so controllers don't depend on
 *    the SDK's response shape.
 */
declare(strict_types=1);

namespace Paythor\SanalPosPro\Model\Api;

use Eticsoft\PaythorClient\Models\Payment\Address;
use Eticsoft\PaythorClient\Models\Payment\Cart;
use Eticsoft\PaythorClient\Models\Payment\Create as PaymentCreate;
use Eticsoft\PaythorClient\Models\Payment\Invoice;
use Eticsoft\PaythorClient\Models\Payment\Order as PaymentOrder;
use Eticsoft\PaythorClient\Models\Payment\Payer;
use Eticsoft\PaythorClient\Models\Payment\Shipping;
use Eticsoft\PaythorClient\PaythorClient;
use Magento\Sales\Api\Data\OrderInterface;
use Paythor\SanalPosPro\Model\Config\PaymentConfig;
use Psr\Log\LoggerInterface;

class PaythorAdapter
{
    public function __construct(
        private readonly PaymentConfig $config,
        private readonly LoggerInterface $logger,
        private readonly PaythorAuthManager $authManager
    ) {
    }

    /**
     * Builds a configured PaythorClient instance.
     *
     * @throws \RuntimeException
     */
    private function buildClient(?int $storeId = null): PaythorClient
    {
        $endpoint = $this->config->getApiEndpoint($storeId);
        if ($endpoint === '') {
            throw new \RuntimeException('Paythor SanalPos Pro API endpoint is not configured.');
        }

        $scheme = parse_url($endpoint, PHP_URL_SCHEME);
        $host   = parse_url($endpoint, PHP_URL_HOST);
        if (!in_array($scheme, ['http', 'https'], true) || !$host) {
            throw new \RuntimeException(sprintf(
                'Paythor SanalPos Pro API endpoint is invalid: "%s". '
                . 'It must be a full URL including scheme, e.g. https://dev-api.paythor.com',
                $endpoint
            ));
        }

        $credentials = $this->authManager->getCredentials($storeId);

        return new PaythorClient([
            'base_url'    => $endpoint,
            'public_key'  => $credentials['public'],
            'private_key' => $credentials['secret'],
            'program_id'  => $this->config->getProgramId($storeId) ?: 1,
            'app_id'      => $this->config->getAppId($storeId) ?: 1,
        ]);
    }

    /**
     * Creates a payment session against Paythor and returns iframe-ready HTML
     * wrapping the gateway's hosted payment_link.
     *
     * @return array{iframe_html:string, transaction_id:string, raw:array}
     * @throws \RuntimeException
     */
    public function createPayment(OrderInterface $order, string $callbackUrl): array
    {
        $storeId = (int)$order->getStoreId();
        $client  = $this->buildClient($storeId);

        $billing  = $order->getBillingAddress();
        $shipAddr = $order->getShippingAddress() ?: $billing;
        $amount   = $this->formatAmount((float)$order->getGrandTotal());
        $currency = (string)$order->getOrderCurrencyCode();
        $orderRef = (string)$order->getIncrementId();

        $paymentData = (new PaymentCreate())
            ->setAmount($amount)
            ->setCurrency($currency)
            ->setMethod('creditcard')
            ->setMerchantReference($orderRef)
            ->setReturnUrl($callbackUrl);

        $payerAddress = $this->buildAddress($billing);

        $payer = (new Payer())
            ->setEmail((string)$order->getCustomerEmail())
            ->setFirstName((string)($billing ? $billing->getFirstname() : $order->getCustomerFirstname()))
            ->setLastName((string)($billing ? $billing->getLastname() : $order->getCustomerLastname()))
            ->setPhone($billing ? (string)$billing->getTelephone() : '')
            ->setIp((string)($order->getRemoteIp() ?: '127.0.0.1'))
            ->setAddress($payerAddress);

        $cart = new Cart();
        foreach ($order->getItems() as $item) {
            if ($item->getParentItem()) {
                continue;
            }
            $cart->addItem(
                (string)$item->getSku(),
                (string)$item->getName(),
                'product',
                $this->formatAmount((float)$item->getPrice()),
                (int)max(1, (int)$item->getQtyOrdered())
            );
        }

        $shipping = (new Shipping())
            ->setFirstName((string)($shipAddr ? $shipAddr->getFirstname() : ''))
            ->setLastName((string)($shipAddr ? $shipAddr->getLastname() : ''))
            ->setPhone((string)($shipAddr ? $shipAddr->getTelephone() : ''))
            ->setEmail((string)$order->getCustomerEmail())
            ->setAddress($this->buildAddress($shipAddr));

        $invoice = (new Invoice())
            ->setId($orderRef)
            ->setFirstName((string)($billing ? $billing->getFirstname() : ''))
            ->setLastName((string)($billing ? $billing->getLastname() : ''))
            ->setPrice($amount)
            ->setQuantity(1);

        $orderData = (new PaymentOrder())
            ->setCart($cart)
            ->setShipping($shipping)
            ->setInvoice($invoice);

        if ($this->config->isDebugEnabled($storeId)) {
            $this->logger->info('Paythor createPayment request', [
                'order'    => $orderRef,
                'amount'   => $amount,
                'currency' => $currency,
            ]);
        }

        try {
            $response = $client->payment()->create($paymentData, $payer, $orderData);
        } catch (\Throwable $e) {
            $this->logger->error('Paythor SDK createPayment failed', [
                'order'   => $orderRef,
                'message' => $e->getMessage(),
            ]);
            throw new \RuntimeException('Paythor gateway error: ' . $e->getMessage(), 0, $e);
        }

        // If the gateway rejects our stored API keys, wipe them and retry
        // exactly once with a freshly-issued pair.
        if ($this->isAuthFailure($response)) {
            $this->logger->warning('Paythor auth failure on payment/create, refreshing API keys.', [
                'order'    => $orderRef,
                'response' => $response,
            ]);
            $this->authManager->clearStoredCredentials($storeId);
            $client = $this->buildClient($storeId);

            try {
                $response = $client->payment()->create($paymentData, $payer, $orderData);
            } catch (\Throwable $e) {
                $this->logger->error('Paythor SDK createPayment retry failed', [
                    'order'   => $orderRef,
                    'message' => $e->getMessage(),
                ]);
                throw new \RuntimeException('Paythor gateway error: ' . $e->getMessage(), 0, $e);
            }
        }

        $statusCode = (int)($response['status_code'] ?? 0);
        $apiStatus  = (string)($response['status'] ?? '');

        if ($statusCode < 200 || $statusCode >= 300 || $apiStatus === 'error') {
            $this->logger->error('Paythor returned non-success response', [
                'order'    => $orderRef,
                'status'   => $statusCode,
                'response' => $response,
            ]);
            $msg = (string)($response['message'] ?? 'Paythor gateway error.');
            throw new \RuntimeException('Paythor gateway error: ' . $msg);
        }

        $paymentLink   = (string)($response['data']['payment_link'] ?? '');
        $transactionId = (string)($response['data']['token'] ?? '');

        if ($paymentLink === '') {
            $this->logger->error('Paythor response missing payment_link', [
                'order'    => $orderRef,
                'response' => $response,
            ]);
            throw new \RuntimeException('Paythor returned an invalid response.');
        }

        $iframeHtml = sprintf(
            '<iframe src="%s" style="width:100%%;min-height:600px;border:0;" allow="payment" allowpaymentrequest></iframe>',
            htmlspecialchars($paymentLink, ENT_QUOTES, 'UTF-8')
        );

        return [
            'iframe_html'    => $iframeHtml,
            'transaction_id' => $transactionId,
            'raw'            => $response,
        ];
    }

    /**
     * Detects "your stored API keys are stale" responses from Paythor.
     */
    private function isAuthFailure(array $response): bool
    {
        $code = (int)($response['status_code'] ?? 0);
        if ($code === 401 || $code === 403) {
            return true;
        }
        $message = strtolower((string)($response['message'] ?? ''));
        if ($message === '') {
            $message = strtolower((string)($response['response'] ?? ''));
        }
        return $message !== '' && (
            str_contains($message, 'public key')
            || str_contains($message, 'invalid api')
            || str_contains($message, 'unauthorized')
        );
    }

    /**
     * Builds an SDK Address from a Magento address (billing or shipping).
     */
    private function buildAddress($magentoAddress): Address
    {
        $address = new Address();
        if (!$magentoAddress) {
            return $address
                ->setLine1('')
                ->setCity('')
                ->setState('')
                ->setPostalCode('')
                ->setCountry('TR');
        }

        $street = $magentoAddress->getStreet();
        if (is_array($street)) {
            $line1 = (string)($street[0] ?? '');
            $line2 = (string)($street[1] ?? '');
        } else {
            $line1 = (string)$street;
            $line2 = '';
        }

        $address->setLine1($line1)
            ->setCity((string)$magentoAddress->getCity())
            ->setState((string)($magentoAddress->getRegion() ?: ''))
            ->setPostalCode((string)$magentoAddress->getPostcode())
            ->setCountry((string)($magentoAddress->getCountryId() ?: 'TR'));

        if ($line2 !== '') {
            $address->setLine2($line2);
        }

        return $address;
    }

    /**
     * Verifies a webhook HMAC-SHA256 signature using the configured secret.
     *
     * @param string $rawBody             Raw HTTP request body, exactly as received.
     * @param string $providedSignature   Hex digest sent by Paythor in the X-Paythor-Signature header.
     * @param int|null $storeId
     */
    public function verifyWebhookSignature(string $rawBody, string $providedSignature, ?int $storeId = null): bool
    {
        $secret = $this->config->getWebhookSecret($storeId);
        if ($secret === '' || $providedSignature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, $secret);

        // Constant-time comparison to defeat timing attacks.
        return hash_equals($expected, strtolower(trim($providedSignature)));
    }

    /**
     * @param float $amount
     */
    private function formatAmount(float $amount): string
    {
        return number_format($amount, 2, '.', '');
    }

    /**
     * Strips obviously sensitive fields before logging (defense in depth –
     * in practice the SDK payload never contains a PAN because the card
     * data is collected inside Paythor's iframe).
     */
    private function redactPayload(array $payload): array
    {
        unset($payload['card'], $payload['cvv'], $payload['pan']);
        return $payload;
    }
}
