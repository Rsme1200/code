<?php
declare(strict_types=1);

namespace Paythor\SanalPosPro\Gateway\Test\Unit\Validator;

use Magento\Payment\Gateway\Validator\ResultInterface;
use Magento\Payment\Gateway\Validator\ResultInterfaceFactory;
use Paythor\SanalPosPro\Gateway\Validator\ResponseValidator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ResponseValidatorTest extends TestCase
{
    private ResponseValidator $validator;
    private ResultInterfaceFactory&MockObject $resultFactory;
    private LoggerInterface&MockObject $logger;

    protected function setUp(): void
    {
        $this->resultFactory = $this->createMock(ResultInterfaceFactory::class);
        $this->logger        = $this->createMock(LoggerInterface::class);

        $this->resultFactory->method('create')
            ->willReturnCallback(function (array $args): ResultInterface {
                $result = $this->createMock(ResultInterface::class);
                $result->method('isValid')->willReturn((bool)($args['isValid'] ?? false));
                return $result;
            });

        $this->validator = new ResponseValidator($this->resultFactory, $this->logger);
    }

    // --- Success scenarios ---

    public function testPassesWhenResponseContainsIframeHtml(): void
    {
        $result = $this->validator->validate([
            'response' => ['data' => ['iframe' => '<iframe src="..."></iframe>']],
        ]);

        $this->assertTrue($result->isValid());
    }

    public function testPassesWhenResponseContainsPaymentLink(): void
    {
        $result = $this->validator->validate([
            'response' => ['data' => ['payment_link' => 'https://pay.example.com/session/abc']],
        ]);

        $this->assertTrue($result->isValid());
    }

    public function testPassesWhenIframeAtTopLevelData(): void
    {
        // ResponseValidator accepts iframe directly at the response root too
        $result = $this->validator->validate([
            'response' => ['iframe' => '<iframe></iframe>'],
        ]);

        $this->assertTrue($result->isValid());
    }

    // --- Failure: error status ---

    public function testFailsWhenStatusIsError(): void
    {
        $this->logger->expects($this->once())->method('warning');

        $result = $this->validator->validate([
            'response' => ['status' => 'error', 'message' => 'Invalid credentials'],
        ]);

        $this->assertFalse($result->isValid());
    }

    public function testFailsWhenStatusIsErrorWithDetailsArray(): void
    {
        $this->logger->expects($this->once())->method('warning');

        $result = $this->validator->validate([
            'response' => [
                'status'  => 'error',
                'details' => ['Field X is required', 'Field Y is invalid'],
            ],
        ]);

        $this->assertFalse($result->isValid());
    }

    public function testFailsWhenStatusIsErrorWithEmptyDetails(): void
    {
        $this->logger->expects($this->once())->method('warning');

        $result = $this->validator->validate([
            'response' => ['status' => 'error', 'details' => [], 'message' => 'Generic error'],
        ]);

        $this->assertFalse($result->isValid());
    }

    // --- Failure: missing iframe content ---

    public function testFailsWhenResponseHasNoIframeAndNoPaymentLink(): void
    {
        $this->logger->expects($this->once())->method('error');

        $result = $this->validator->validate([
            'response' => ['data' => ['transaction_id' => 'txn_123']],
        ]);

        $this->assertFalse($result->isValid());
    }

    public function testFailsWhenResponseIsEmpty(): void
    {
        $this->logger->expects($this->once())->method('error');

        $result = $this->validator->validate(['response' => []]);

        $this->assertFalse($result->isValid());
    }

    public function testFailsWhenIframeValueIsEmptyString(): void
    {
        $this->logger->expects($this->once())->method('error');

        $result = $this->validator->validate([
            'response' => ['data' => ['iframe' => '']],
        ]);

        $this->assertFalse($result->isValid());
    }
}
