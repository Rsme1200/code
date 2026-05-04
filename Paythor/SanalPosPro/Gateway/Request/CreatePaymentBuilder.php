<?php
declare(strict_types=1);

namespace Paythor\SanalPosPro\Gateway\Request;

use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Payment\Gateway\Request\BuilderInterface;

/**
 * Builds the flat data array passed to PaythorClient::placeRequest().
 *
 * Mirrors createPaymentFromQuote() in PaythorAdapter exactly:
 *   - Item loop with effectiveUnit = (rowTotalInclTax - discount) / qty
 *   - SHIPPING line item when shippingInclTax > 0
 *   - ADJUSTMENT line item when |grandTotal - cartSum| >= 0.01
 *   - Address normalisation (state fallback chain: region → regionCode → city → '-')
 *
 * Expected $buildSubject keys:
 *   'quote'        CartInterface   active quote (required)
 *   'callback_url' string          Paythor return_url (required)
 *   'remote_ip'    string          customer IP (optional; falls back to RemoteAddress)
 */
class CreatePaymentBuilder implements BuilderInterface
{
    public function __construct(
        private readonly RemoteAddress $remoteAddress
    ) {
    }

    public function build(array $buildSubject): array
    {
        /** @var \Magento\Quote\Model\Quote $quote */
        $quote       = $buildSubject['quote'];
        $callbackUrl = (string)($buildSubject['callback_url'] ?? '');
        $remoteIp    = (string)($buildSubject['remote_ip'] ?? '');
        if ($remoteIp === '') {
            $remoteIp = $this->remoteAddress->getRemoteAddress() ?: '127.0.0.1';
        }

        $billing      = $quote->getBillingAddress();
        $shippingAddr = $quote->getShippingAddress() ?: $billing;

        $firstName     = (string)($billing && $billing->getFirstname() ? $billing->getFirstname() : $quote->getCustomerFirstname());
        $lastName      = (string)($billing && $billing->getLastname()  ? $billing->getLastname()  : $quote->getCustomerLastname());
        $customerEmail = (string)($quote->getCustomerEmail() ?: ($billing ? $billing->getEmail() : ''));

        // --- Cart items (mirrors createPaymentFromQuote item loop exactly) ---
        $cartItems     = [];
        $itemsRowTotal = 0.0;

        foreach ($quote->getAllVisibleItems() as $item) {
            $qty = (int)$item->getQty();
            if ($qty <= 0) {
                continue;
            }

            $rowTotalInclTax = (float)$item->getRowTotalInclTax();
            $discountAmount  = (float)$item->getDiscountAmount();
            $effectiveRow    = max(0.0, $rowTotalInclTax - $discountAmount);
            $effectiveUnit   = $effectiveRow / $qty;
            $itemsRowTotal  += $effectiveRow;

            $cartItems[] = [
                'sku'   => (string)$item->getSku(),
                'name'  => (string)$item->getName(),
                'type'  => 'product',
                'price' => number_format($effectiveUnit, 2, '.', ''),
                'qty'   => $qty,
            ];
        }

        $shippingAmount = $shippingAddr ? (float)$shippingAddr->getShippingInclTax() : 0.0;
        if ($shippingAmount > 0.0) {
            $cartItems[] = [
                'sku'   => 'SHIPPING',
                'name'  => 'Shipping',
                'type'  => 'shipping',
                'price' => number_format($shippingAmount, 2, '.', ''),
                'qty'   => 1,
            ];
        }

        $grandTotal = (float)$quote->getGrandTotal();
        $cartSum    = round($itemsRowTotal + $shippingAmount, 2);
        $diff       = round($grandTotal - $cartSum, 2);
        if (abs($diff) >= 0.01) {
            $cartItems[] = [
                'sku'   => 'ADJUSTMENT',
                'name'  => $diff > 0 ? 'Fee Adjustment' : 'Discount Adjustment',
                'type'  => 'discount',
                'price' => number_format($diff, 2, '.', ''),
                'qty'   => 1,
            ];
        }

        $orderRef = (string)($quote->getReservedOrderId() ?: $quote->getId());
        $currency = (string)($quote->getQuoteCurrencyCode() ?: 'TRY');
        $amount   = number_format($grandTotal, 2, '.', '');

        return [
            'store_id'           => (int)$quote->getStoreId(),
            'amount'             => $amount,
            'currency'           => $currency,
            'method'             => 'creditcard',
            'merchant_reference' => $orderRef,
            'callback_url'       => $callbackUrl,
            'cart_items'         => $cartItems,
            'payer'              => [
                'first_name' => $firstName,
                'last_name'  => $lastName,
                'email'      => $customerEmail,
                'phone'      => $billing ? (string)$billing->getTelephone() : '',
                'ip'         => $remoteIp,
                'address'    => $this->buildAddressData($billing ?: $shippingAddr),
            ],
            'shipping'           => [
                'first_name' => $firstName,
                'last_name'  => $lastName,
                'phone'      => $shippingAddr ? (string)$shippingAddr->getTelephone() : '',
                'email'      => $customerEmail,
                'address'    => $this->buildAddressData($shippingAddr ?: $billing),
            ],
            'invoice'            => [
                'id'         => $orderRef,
                'first_name' => $firstName,
                'last_name'  => $lastName,
                'price'      => $amount,
                'quantity'   => 1,
            ],
        ];
    }

    /**
     * Mirrors buildPaythorAddress() + normalizeRequiredValue() from PaythorAdapter.
     */
    private function buildAddressData(?object $address): array
    {
        $street   = $address ? (array)$address->getStreet() : [];
        $city     = $address ? (string)$address->getCity() : '';
        $stateRaw = $address
            ? (string)($address->getRegion() ?: $address->getRegionCode() ?: '')
            : '';

        return [
            'country'     => $address ? (string)$address->getCountryId() : '',
            'city'        => $city,
            'line1'       => (string)($street[0] ?? '-'),
            'postal_code' => $address ? (string)$address->getPostcode() : '',
            'state'       => $this->normalizeRequiredValue(
                $stateRaw,
                $this->normalizeRequiredValue($city, '-')
            ),
        ];
    }

    private function normalizeRequiredValue(string $value, string $fallback): string
    {
        $value = trim($value);
        return $value === '' ? $fallback : $value;
    }
}
