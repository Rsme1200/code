<?php
declare(strict_types=1);

namespace Paythor\SanalPosPro\Gateway\Response;

use Magento\Payment\Gateway\Response\HandlerInterface;
use Psr\Log\LoggerInterface;

/**
 * Processes the Paythor create_payment API response.
 *
 * Mirrors extractIframe() from PaythorAdapter exactly:
 *   - Prefers 'data.iframe' (raw iframe HTML from Paythor)
 *   - Falls back to wrapping 'data.payment_link' in a sandboxed <iframe> tag
 *   - Stores iframe_html + transaction_id in the quote payment's
 *     additional_information so the Create controller can retrieve them
 *     after the command executes.
 *
 * $handlingSubject keys (set by the calling command):
 *   'quote'  CartInterface  active quote (used to access the payment object)
 *
 * $response is the raw array returned by PaythorClient::placeRequest().
 */
class CreatePaymentHandler implements HandlerInterface
{
    public function __construct(
        private readonly LoggerInterface $logger
    ) {
    }

    public function handle(array $handlingSubject, array $response): void
    {
        $iframeHtml    = $this->extractIframe($response);
        $data          = $response['data'] ?? $response;
        $transactionId = (string)($data['transaction_id']
            ?? $data['id']
            ?? $response['transaction_id']
            ?? '');

        // Store on the quote's payment object so the controller can read back
        // paythor_iframe_html and paythor_transaction_id without re-parsing.
        $quote = $handlingSubject['quote'] ?? null;
        if ($quote !== null) {
            $payment = $quote->getPayment();
            $payment->setAdditionalInformation('paythor_iframe_html', $iframeHtml);
            $payment->setAdditionalInformation('paythor_transaction_id', $transactionId);
        }

        $this->logger->info('Paythor CreatePaymentHandler: response processed', [
            'has_iframe'     => $iframeHtml !== '',
            'transaction_id' => $transactionId ?: 'none',
        ]);
    }

    /**
     * Mirrors PaythorAdapter::extractIframe() exactly.
     * Priority: iframe HTML > payment_link URL wrapped in <iframe>.
     */
    private function extractIframe(array $response): string
    {
        $data = $response['data'] ?? $response;

        if (!empty($data['iframe'])) {
            return (string)$data['iframe'];
        }

        if (!empty($data['payment_link'])) {
            $url = htmlspecialchars((string)$data['payment_link'], ENT_QUOTES);
            return '<iframe src="' . $url . '" width="100%" height="600" frameborder="0" allowfullscreen></iframe>';
        }

        return '';
    }
}
