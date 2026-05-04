<?php
declare(strict_types=1);

namespace Paythor\SanalPosPro\Gateway\Http\Client;

use Eticsoft\PaythorClient\Models\Payment\Address;
use Eticsoft\PaythorClient\Models\Payment\Cart;
use Eticsoft\PaythorClient\Models\Payment\Create;
use Eticsoft\PaythorClient\Models\Payment\Invoice;
use Eticsoft\PaythorClient\Models\Payment\Order as PaythorOrder;
use Eticsoft\PaythorClient\Models\Payment\Payer;
use Eticsoft\PaythorClient\Models\Payment\Shipping;
use Eticsoft\PaythorClient\PaythorClient as EticPaythorClient;
use Magento\Payment\Gateway\Http\ClientInterface;
use Magento\Payment\Gateway\Http\TransferInterface;
use Paythor\SanalPosPro\Gateway\Config\Config;
use Psr\Log\LoggerInterface;

/**
 * Gateway HTTP client for the create_payment command.
 *
 * Receives the flat request array from TransferFactory and reconstructs
 * the Eticsoft SDK objects, mirroring the instantiation logic inside
 * PaythorAdapter::getClient() and createPaymentFromQuote() exactly.
 * PaythorAdapter remains the live path; this client is the migration target.
 */
class PaythorClient implements ClientInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly LoggerInterface $logger
    ) {
    }

    public function placeRequest(TransferInterface $transferObject): array
    {
        $request = $transferObject->getBody();
        $storeId = (int)($request['store_id'] ?? 0);

        $client = $this->buildSdkClient($storeId);

        // --- Cart (mirrors createPaymentFromQuote cart loop exactly) ---
        $cart = new Cart();
        foreach ((array)($request['cart_items'] ?? []) as $item) {
            $cart->addItem(
                (string)$item['sku'],
                (string)$item['name'],
                (string)$item['type'],
                (string)$item['price'],
                (int)$item['qty']
            );
        }

        // --- Payer ---
        $payer = new Payer();
        $payer->setFirstName((string)($request['payer']['first_name'] ?? ''));
        $payer->setLastName((string)($request['payer']['last_name'] ?? ''));
        $payer->setEmail((string)($request['payer']['email'] ?? ''));
        $payer->setPhone((string)($request['payer']['phone'] ?? ''));
        $payer->setAddress($this->buildSdkAddress((array)($request['payer']['address'] ?? [])));
        $payer->setIp((string)($request['payer']['ip'] ?? '127.0.0.1'));

        // --- Shipping ---
        $shipping = new Shipping();
        $shipping->setFirstName((string)($request['shipping']['first_name'] ?? ''));
        $shipping->setLastName((string)($request['shipping']['last_name'] ?? ''));
        $shipping->setPhone((string)($request['shipping']['phone'] ?? ''));
        $shipping->setEmail((string)($request['shipping']['email'] ?? ''));
        $shipping->setAddress($this->buildSdkAddress((array)($request['shipping']['address'] ?? [])));

        // --- Invoice ---
        $invoice = new Invoice();
        $invoice->setId((string)($request['invoice']['id'] ?? ''));
        $invoice->setFirstName((string)($request['invoice']['first_name'] ?? ''));
        $invoice->setLastName((string)($request['invoice']['last_name'] ?? ''));
        $invoice->setPrice((string)($request['invoice']['price'] ?? '0.00'));
        $invoice->setQuantity((int)($request['invoice']['quantity'] ?? 1));

        // --- Order ---
        $orderModel = new PaythorOrder();
        $orderModel->setCart($cart);
        $orderModel->setShipping($shipping);
        $orderModel->setInvoice($invoice);

        // --- Create Payment ---
        $create = new Create();
        $create->setAmount((string)($request['amount'] ?? ''));
        $create->setCurrency((string)($request['currency'] ?? 'TRY'));
        $create->setMethod((string)($request['method'] ?? 'creditcard'));
        $create->setMerchantReference((string)($request['merchant_reference'] ?? ''));
        $create->setReturnUrl((string)($request['callback_url'] ?? ''));

        if ($this->config->isDebugEnabled($storeId)) {
            $this->logger->info('Paythor Gateway Client: createPayment request', [
                'merchant_reference' => $request['merchant_reference'] ?? '',
                'amount'             => $request['amount'] ?? '',
                'currency'           => $request['currency'] ?? '',
            ]);
        }

        try {
            $response = $client->payment()->create($create, $payer, $orderModel);
        } catch (\Throwable $e) {
            $this->logger->error('Paythor Gateway Client: SDK call failed', [
                'merchant_reference' => $request['merchant_reference'] ?? '',
                'message'            => $e->getMessage(),
            ]);
            throw new \RuntimeException('Paythor gateway error: ' . $e->getMessage(), 0, $e);
        }

        if ($this->config->isDebugEnabled($storeId)) {
            $this->logger->info('Paythor Gateway Client: createPayment response', [
                'merchant_reference' => $request['merchant_reference'] ?? '',
                'status'             => $response['status'] ?? 'unknown',
            ]);
        }

        return $response;
    }

    /**
     * Mirrors PaythorAdapter::getClient() exactly.
     */
    private function buildSdkClient(int $storeId): EticPaythorClient
    {
        $publicKey  = $this->config->getPublicKey($storeId);
        $privateKey = $this->config->getPrivateKey($storeId);
        $appId      = $this->config->getAppId($storeId);

        if ($publicKey === '' || $privateKey === '') {
            throw new \RuntimeException(
                'Paythor is not connected. Please complete the Paythor setup in Admin.'
            );
        }

        if ($appId === 0) {
            throw new \RuntimeException(
                'Magento App ID is not set. Please configure it in Admin -> Paythor settings.'
            );
        }

        $client = new EticPaythorClient(['base_url' => Config::API_BASE_URL]);
        $client->setPublicKey($publicKey);
        $client->setPrivateKey($privateKey);
        $client->setProgramId(Config::PROGRAM_ID);
        $client->setAppId($appId);

        return $client;
    }

    /**
     * Reconstructs an Eticsoft Address SDK object from the builder's flat array.
     * Field names mirror buildAddressData() in CreatePaymentBuilder.
     */
    private function buildSdkAddress(array $addressData): Address
    {
        $address = new Address();
        $address->setCountry((string)($addressData['country'] ?? ''));
        $address->setCity((string)($addressData['city'] ?? ''));
        $address->setLine1((string)($addressData['line1'] ?? '-'));
        $address->setPostalCode((string)($addressData['postal_code'] ?? ''));
        $address->setState((string)($addressData['state'] ?? '-'));
        return $address;
    }
}
