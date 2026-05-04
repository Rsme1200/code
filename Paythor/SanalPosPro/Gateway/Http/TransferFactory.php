<?php
declare(strict_types=1);

namespace Paythor\SanalPosPro\Gateway\Http;

use Magento\Payment\Gateway\Http\TransferBuilder;
use Magento\Payment\Gateway\Http\TransferFactoryInterface;
use Magento\Payment\Gateway\Http\TransferInterface;

/**
 * Packages the CreatePaymentBuilder output into a Gateway Transfer object.
 *
 * The Paythor Gateway Client is SDK-based rather than raw-HTTP, so the
 * Transfer carries only a body (the builder's flat array). Headers, auth,
 * and URI fields are intentionally left empty — the Client derives those
 * from the Gateway\Config\Config credentials at request time.
 */
class TransferFactory implements TransferFactoryInterface
{
    public function __construct(
        private readonly TransferBuilder $transferBuilder
    ) {
    }

    public function create(array $request): TransferInterface
    {
        return $this->transferBuilder
            ->setBody($request)
            ->build();
    }
}
