<?php
declare(strict_types=1);

namespace Paythor\SanalPosPro\Gateway\Validator;

use Magento\Payment\Gateway\Validator\AbstractValidator;
use Magento\Payment\Gateway\Validator\ResultInterface;
use Magento\Payment\Gateway\Validator\ResultInterfaceFactory;
use Psr\Log\LoggerInterface;

/**
 * Validates the Paythor API response for the create_payment command.
 *
 * Two checks mirror PaythorAdapter::createPaymentFromQuote() error handling:
 *
 *   Check 1 — mirrors lines 196-203 in PaythorAdapter:
 *     If response['status'] === 'error', extract the human-readable reason
 *     from response['details'] or response['message'] and fail.
 *
 *   Check 2 — mirrors lines 218-224 in PaythorAdapter:
 *     If neither 'data.iframe' nor 'data.payment_link' is present in the
 *     response, the gateway returned a malformed payload — fail.
 *
 * On checkout failure the GatewayCommand wraps the ResultInterface failure
 * in a CommandException, which the controller catches and converts to a
 * user-facing JSON error without crashing the checkout page.
 */
class ResponseValidator extends AbstractValidator
{
    public function __construct(
        ResultInterfaceFactory $resultFactory,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct($resultFactory);
    }

    public function validate(array $validationSubject): ResultInterface
    {
        $response = $validationSubject['response'] ?? [];

        // --- Check 1: API-level error status (mirrors PaythorAdapter lines 196-203) ---
        if (($response['status'] ?? '') === 'error') {
            $details = $response['details'] ?? [];
            $reason  = is_array($details) && $details !== []
                ? implode(' | ', array_map(static fn($item): string => (string)$item, $details))
                : (string)($response['message'] ?? 'Unknown gateway error.');

            $this->logger->warning('Paythor ResponseValidator: API returned error status', [
                'reason' => $reason,
            ]);

            return $this->createResult(false, [__('Paythor validation failed: %1', $reason)]);
        }

        // --- Check 2: Response must contain renderable iframe content (mirrors lines 218-224) ---
        $data      = $response['data'] ?? $response;
        $hasIframe = !empty($data['iframe']) || !empty($data['payment_link']);

        if (!$hasIframe) {
            $this->logger->error('Paythor ResponseValidator: malformed response — no iframe or payment_link', [
                'response_keys' => array_keys($response),
            ]);

            return $this->createResult(false, [__('Paythor returned an invalid response.')]);
        }

        return $this->createResult(true);
    }
}
