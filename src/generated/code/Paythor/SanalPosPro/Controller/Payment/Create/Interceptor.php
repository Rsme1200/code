<?php
namespace Paythor\SanalPosPro\Controller\Payment\Create;

/**
 * Interceptor class for @see \Paythor\SanalPosPro\Controller\Payment\Create
 */
class Interceptor extends \Paythor\SanalPosPro\Controller\Payment\Create implements \Magento\Framework\Interception\InterceptorInterface
{
    use \Magento\Framework\Interception\Interceptor;

    public function __construct(\Magento\Framework\Controller\Result\JsonFactory $jsonFactory, \Magento\Framework\App\RequestInterface $request, \Magento\Framework\Data\Form\FormKey\Validator $formKeyValidator, \Magento\Checkout\Model\Session $checkoutSession, \Magento\Quote\Api\CartRepositoryInterface $cartRepository, \Magento\Quote\Api\CartManagementInterface $cartManagement, \Magento\Sales\Api\OrderRepositoryInterface $orderRepository, \Magento\Sales\Api\OrderManagementInterface $orderManagement, \Paythor\SanalPosPro\Model\Api\PaythorAdapter $paythorAdapter, \Paythor\SanalPosPro\Model\Config\PaymentConfig $paymentConfig, \Magento\Framework\UrlInterface $urlBuilder, \Psr\Log\LoggerInterface $logger)
    {
        $this->___init();
        parent::__construct($jsonFactory, $request, $formKeyValidator, $checkoutSession, $cartRepository, $cartManagement, $orderRepository, $orderManagement, $paythorAdapter, $paymentConfig, $urlBuilder, $logger);
    }

    /**
     * {@inheritdoc}
     */
    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        $pluginInfo = $this->pluginList->getNext($this->subjectType, 'execute');
        return $pluginInfo ? $this->___callPlugins('execute', func_get_args(), $pluginInfo) : parent::execute();
    }
}
