<?php
declare(strict_types=1);

namespace Paythor\SanalPosPro\Gateway\Test\Unit\Request;

use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Payment\Gateway\Data\OrderAdapterInterface;
use Magento\Payment\Gateway\Data\PaymentDataObjectInterface;
use Paythor\SanalPosPro\Gateway\Request\AuthorizeRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AuthorizeRequestTest extends TestCase
{
    private AuthorizeRequest $builder;
    private RemoteAddress&MockObject $remoteAddress;

    protected function setUp(): void
    {
        $this->remoteAddress = $this->createMock(RemoteAddress::class);
        $this->builder       = new AuthorizeRequest($this->remoteAddress);
    }

    private function makeSubject(array $overrides = []): array
    {
        $order = $this->createMock(OrderAdapterInterface::class);
        $order->method('getCurrencyCode')->willReturn($overrides['currency'] ?? 'TRY');
        $order->method('getStoreId')->willReturn($overrides['store_id'] ?? 1);
        $order->method('getOrderIncrementId')->willReturn($overrides['increment_id'] ?? '000000001');

        $payment = $this->createMock(PaymentDataObjectInterface::class);
        $payment->method('getOrder')->willReturn($order);

        return [
            'payment'      => $payment,
            'amount'       => $overrides['amount'] ?? 100.00,
            'callback_url' => $overrides['callback_url'] ?? 'https://example.com/callback',
        ];
    }

    public function testBuildReturnsAllRequiredKeys(): void
    {
        $this->remoteAddress->method('getRemoteAddress')->willReturn('192.168.1.1');

        $result = $this->builder->build($this->makeSubject());

        foreach (['store_id', 'amount', 'currency', 'method', 'merchant_reference', 'callback_url', 'remote_ip'] as $key) {
            $this->assertArrayHasKey($key, $result);
        }
    }

    public function testBuildFormatsAmountToTwoDecimals(): void
    {
        $this->remoteAddress->method('getRemoteAddress')->willReturn('1.2.3.4');

        $result = $this->builder->build($this->makeSubject(['amount' => 99.9]));

        $this->assertSame('99.90', $result['amount']);
    }

    public function testBuildRoundsTwoDecimalsCorrectly(): void
    {
        $this->remoteAddress->method('getRemoteAddress')->willReturn('1.2.3.4');

        $result = $this->builder->build($this->makeSubject(['amount' => 10.999]));

        $this->assertSame('11.00', $result['amount']);
    }

    public function testBuildSetsMethodToCreditcard(): void
    {
        $this->remoteAddress->method('getRemoteAddress')->willReturn('1.2.3.4');

        $result = $this->builder->build($this->makeSubject());

        $this->assertSame('creditcard', $result['method']);
    }

    public function testBuildUsesTryWhenCurrencyCodeIsNull(): void
    {
        $this->remoteAddress->method('getRemoteAddress')->willReturn('1.2.3.4');

        $order = $this->createMock(OrderAdapterInterface::class);
        $order->method('getCurrencyCode')->willReturn(null);
        $order->method('getStoreId')->willReturn(1);
        $order->method('getOrderIncrementId')->willReturn('000000002');

        $payment = $this->createMock(PaymentDataObjectInterface::class);
        $payment->method('getOrder')->willReturn($order);

        $result = $this->builder->build(['payment' => $payment, 'amount' => 50.0, 'callback_url' => '']);

        $this->assertSame('TRY', $result['currency']);
    }

    public function testBuildMapsOrderIncrementIdToMerchantReference(): void
    {
        $this->remoteAddress->method('getRemoteAddress')->willReturn('1.2.3.4');

        $result = $this->builder->build($this->makeSubject(['increment_id' => '100000042']));

        $this->assertSame('100000042', $result['merchant_reference']);
    }

    public function testBuildFallsBackToLocalhostWhenRemoteAddressEmpty(): void
    {
        $this->remoteAddress->method('getRemoteAddress')->willReturn(false);

        $result = $this->builder->build($this->makeSubject());

        $this->assertSame('127.0.0.1', $result['remote_ip']);
    }

    public function testBuildPassesCallbackUrlThrough(): void
    {
        $this->remoteAddress->method('getRemoteAddress')->willReturn('1.2.3.4');
        $url = 'https://shop.example.com/paythor/payment/callback';

        $result = $this->builder->build($this->makeSubject(['callback_url' => $url]));

        $this->assertSame($url, $result['callback_url']);
    }
}
