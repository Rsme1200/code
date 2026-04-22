<?php
namespace Paythor\SanalPosPro\Controller\Webhook\Notify;

/**
 * Interceptor class for @see \Paythor\SanalPosPro\Controller\Webhook\Notify
 */
class Interceptor extends \Paythor\SanalPosPro\Controller\Webhook\Notify implements \Magento\Framework\Interception\InterceptorInterface
{
    use \Magento\Framework\Interception\Interceptor;

    public function __construct(\Magento\Framework\Controller\Result\JsonFactory $jsonFactory, \Magento\Framework\App\Request\Http $request, \Paythor\SanalPosPro\Model\Api\PaythorAdapter $paythorAdapter, \Magento\Sales\Model\ResourceModel\Order\CollectionFactory $orderCollectionFactory, \Magento\Sales\Api\OrderRepositoryInterface $orderRepository, \Magento\Sales\Api\OrderManagementInterface $orderManagement, \Magento\Sales\Api\InvoiceManagementInterface $invoiceManagement, \Magento\Framework\DB\Transaction $transaction, \Magento\Sales\Model\Order\Email\Sender\OrderSender $orderSender, \Magento\Sales\Model\Order\Email\Sender\InvoiceSender $invoiceSender, \Psr\Log\LoggerInterface $logger)
    {
        $this->___init();
        parent::__construct($jsonFactory, $request, $paythorAdapter, $orderCollectionFactory, $orderRepository, $orderManagement, $invoiceManagement, $transaction, $orderSender, $invoiceSender, $logger);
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
