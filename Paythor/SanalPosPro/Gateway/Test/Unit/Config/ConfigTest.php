<?php
declare(strict_types=1);

namespace Paythor\SanalPosPro\Gateway\Test\Unit\Config;

use Magento\Payment\Gateway\Config\Config as GatewayConfig;
use Paythor\SanalPosPro\Gateway\Config\Config;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ConfigTest extends TestCase
{
    private Config $config;
    private GatewayConfig&MockObject $gatewayConfig;

    protected function setUp(): void
    {
        $this->gatewayConfig = $this->createMock(GatewayConfig::class);
        $this->config        = new Config($this->gatewayConfig);
    }

    public function testConstants(): void
    {
        $this->assertSame('paythor_sanalpospro', Config::METHOD_CODE);
        $this->assertSame(1, Config::PROGRAM_ID);
        $this->assertSame(105, Config::MAGENTO_APP_ID);
        $this->assertSame('https://live-api.sanalpospro.com', Config::API_BASE_URL);
    }

    public function testIsActiveReadsCorrectKey(): void
    {
        $this->gatewayConfig->method('getValue')
            ->with(Config::KEY_ACTIVE, null)
            ->willReturn('1');

        $this->assertTrue($this->config->isActive());
    }

    public function testIsActiveFalseWhenDisabled(): void
    {
        $this->gatewayConfig->method('getValue')
            ->with(Config::KEY_ACTIVE, null)
            ->willReturn('0');

        $this->assertFalse($this->config->isActive());
    }

    public function testGetPublicKeyTrimsWhitespace(): void
    {
        $this->gatewayConfig->method('getValue')
            ->with(Config::KEY_PUBLIC_KEY, null)
            ->willReturn('  pub-key-123  ');

        $this->assertSame('pub-key-123', $this->config->getPublicKey());
    }

    public function testGetPrivateKeyTrimsWhitespace(): void
    {
        $this->gatewayConfig->method('getValue')
            ->with(Config::KEY_PRIVATE_KEY, null)
            ->willReturn('  priv-key-456  ');

        $this->assertSame('priv-key-456', $this->config->getPrivateKey());
    }

    public function testIsConnectedTrueWhenBothKeysPresent(): void
    {
        $this->gatewayConfig->method('getValue')
            ->willReturnMap([
                [Config::KEY_PUBLIC_KEY,  null, 'pub-key'],
                [Config::KEY_PRIVATE_KEY, null, 'priv-key'],
            ]);

        $this->assertTrue($this->config->isConnected());
    }

    public function testIsConnectedFalseWhenPublicKeyEmpty(): void
    {
        $this->gatewayConfig->method('getValue')
            ->willReturnMap([
                [Config::KEY_PUBLIC_KEY,  null, ''],
                [Config::KEY_PRIVATE_KEY, null, 'priv-key'],
            ]);

        $this->assertFalse($this->config->isConnected());
    }

    public function testIsConnectedFalseWhenPrivateKeyEmpty(): void
    {
        $this->gatewayConfig->method('getValue')
            ->willReturnMap([
                [Config::KEY_PUBLIC_KEY,  null, 'pub-key'],
                [Config::KEY_PRIVATE_KEY, null, ''],
            ]);

        $this->assertFalse($this->config->isConnected());
    }

    public function testIsOperationalFalseWhenInactive(): void
    {
        $this->gatewayConfig->method('getValue')
            ->willReturnMap([
                [Config::KEY_ACTIVE,      null, '0'],
                [Config::KEY_PUBLIC_KEY,  null, 'pub-key'],
                [Config::KEY_PRIVATE_KEY, null, 'priv-key'],
            ]);

        $this->assertFalse($this->config->isOperational());
    }

    public function testIsOperationalTrueWhenActiveAndConnected(): void
    {
        $this->gatewayConfig->method('getValue')
            ->willReturnMap([
                [Config::KEY_ACTIVE,      null, '1'],
                [Config::KEY_PUBLIC_KEY,  null, 'pub-key'],
                [Config::KEY_PRIVATE_KEY, null, 'priv-key'],
            ]);

        $this->assertTrue($this->config->isOperational());
    }

    public function testGetAppIdFallsBackToDefaultWhenZero(): void
    {
        $this->gatewayConfig->method('getValue')
            ->with(Config::KEY_APP_ID, null)
            ->willReturn('0');

        $this->assertSame(Config::MAGENTO_APP_ID, $this->config->getAppId());
    }

    public function testGetAppIdReturnsConfiguredValue(): void
    {
        $this->gatewayConfig->method('getValue')
            ->with(Config::KEY_APP_ID, null)
            ->willReturn('42');

        $this->assertSame(42, $this->config->getAppId());
    }
}
