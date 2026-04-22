<?php
namespace Paythor\SanalPosPro\Controller\Payment\Callback;

/**
 * Interceptor class for @see \Paythor\SanalPosPro\Controller\Payment\Callback
 */
class Interceptor extends \Paythor\SanalPosPro\Controller\Payment\Callback implements \Magento\Framework\Interception\InterceptorInterface
{
    use \Magento\Framework\Interception\Interceptor;

    public function __construct(\Magento\Framework\Controller\Result\RawFactory $rawFactory, \Magento\Framework\App\RequestInterface $request, \Psr\Log\LoggerInterface $logger)
    {
        $this->___init();
        parent::__construct($rawFactory, $request, $logger);
    }

    /**
     * {@inheritdoc}
     */
    public function execute()
    {
        $pluginInfo = $this->pluginList->getNext($this->subjectType, 'execute');
        return $pluginInfo ? $this->___callPlugins('execute', func_get_args(), $pluginInfo) : parent::execute();
    }
}
