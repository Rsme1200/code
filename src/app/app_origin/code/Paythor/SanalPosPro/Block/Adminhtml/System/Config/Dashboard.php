<?php
/**
 * File: app/code/Paythor/SanalPosPro/Block/Adminhtml/System/Config/Dashboard.php
 *
 * Custom fieldset renderer for the Paythor SanalPos Pro payment group.
 *
 * Renders the standalone Paythor admin dashboard (the same React app that
 * ships with the WordPress / WooCommerce plugin) directly inside the
 * Stores > Configuration > Sales > Payment Methods page, replacing the
 * default Magento field list rendering.
 *
 * The underlying <field> definitions are kept in system.xml so existing
 * config_path values (active, sandbox_mode, merchant_email, ...) remain
 * editable via the Magento config API and so PaymentConfig keeps working
 * even though they are no longer rendered as form fields here.
 */
declare(strict_types=1);

namespace Paythor\SanalPosPro\Block\Adminhtml\System\Config;

use Magento\Backend\Block\Context;
use Magento\Backend\Model\Auth\Session as AuthSession;
use Magento\Config\Block\System\Config\Form\Fieldset;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\View\Helper\Js;
use Magento\Framework\View\Helper\SecureHtmlRenderer;
use Magento\Store\Model\StoreManagerInterface;
use Paythor\SanalPosPro\Model\Config\PaymentConfig;

class Dashboard extends Fieldset
{
    public function __construct(
        Context $context,
        AuthSession $authSession,
        Js $jsHelper,
        private readonly StoreManagerInterface $storeManager,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly EncryptorInterface $encryptor,
        private readonly FormKey $formKey,
        array $data = [],
        ?SecureHtmlRenderer $secureRenderer = null
    ) {
        parent::__construct($context, $authSession, $jsHelper, $data, $secureRenderer);
    }

    /**
     * Override default fieldset render: emit a single block containing the
     * Paythor dashboard mount point, its module bundle and stylesheet.
     */
    public function render(AbstractElement $element)
    {
        $this->setElement($element);

        $token       = (string)$this->scopeConfig->getValue(PaymentConfig::XML_PATH_API_KEY);
        $programId   = (int)$this->scopeConfig->getValue(PaymentConfig::XML_PATH_PROGRAM_ID) ?: 1;
        $appId       = (int)$this->scopeConfig->getValue(PaymentConfig::XML_PATH_APP_ID) ?: 1;
        $apiEndpoint = rtrim((string)$this->scopeConfig->getValue(
            $this->scopeConfig->isSetFlag(PaymentConfig::XML_PATH_SANDBOX_MODE)
                ? PaymentConfig::XML_PATH_SANDBOX_ENDPOINT
                : PaymentConfig::XML_PATH_PRODUCTION_ENDPOINT
        ), '/');

        $store    = $this->storeManager->getStore();
        $storeUrl = (string)$store->getBaseUrl();

        $jsUrl    = $this->getViewFileUrl('Paythor_SanalPosPro::js/paythor-dashboard/index.js');
        $cssUrl   = $this->getViewFileUrl('Paythor_SanalPosPro::css/paythor-dashboard/index.css');
        $adminCss = $this->getViewFileUrl('Paythor_SanalPosPro::css/paythor-dashboard/admin.css');

        $proxyUrl = $this->getUrl('paythor_admin/proxy/index');
        $formKey  = (string)$this->formKey->getFormKey();

        $generalSettings = [
            'order_status' => [
                'default_value' => (string)$this->scopeConfig->getValue(PaymentConfig::XML_PATH_ORDER_STATUS) ?: 'pending',
                'options'       => [
                    'pending'         => 'Pending',
                    'pending_payment' => 'Pending Payment',
                    'processing'      => 'Processing',
                    'complete'        => 'Complete',
                ],
            ],
            'currency_convert' => [
                'default_value' => 'no',
                'options'       => ['yes' => 'Yes', 'no' => 'No'],
            ],
            'showInstallmentsTabs' => [
                'default_value' => 'no',
                'options'       => ['yes' => 'Yes', 'no' => 'No'],
            ],
            'paymentPageTheme' => [
                'default_value' => 'modern',
                'options'       => ['classic' => 'Classic', 'modern' => 'Modern'],
            ],
        ];

        $proxyUrl = $proxyUrl !== '' ? $proxyUrl : '/';

        $headerHtml = $this->_getHeaderHtml($element);

        $token    = $this->escapeHtmlAttr($token);
        $storeUrl = $this->escapeHtmlAttr($storeUrl);
        $appId    = (int)$appId;
        $programId = (int)$programId;

        $generalSettingsJson = json_encode(
            $generalSettings,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
        $proxyUrlJs    = $this->escapeJs($proxyUrl);
        $formKeyJs     = $this->escapeJs($formKey);
        $storeUrlJs    = $this->escapeJs($storeUrl);
        $cssUrlJs      = $this->escapeJs($cssUrl);

        $body = <<<HTML
<tr id="row_{$element->getHtmlId()}_dashboard">
    <td colspan="5" class="paythor-dashboard-cell" style="padding:0;border:0;">
        <link rel="stylesheet" href="{$adminCss}"/>
        <link rel="stylesheet" href="{$cssUrl}"/>
        <div class="paythor-dashboard-wrap" style="background:#fff;min-height:600px;">
            <div id="root"
                 data-token="{$token}"
                 data-platform="magento"
                 data-website="{$storeUrl}"
                 data-app-id="{$appId}"
                 data-program-id="{$programId}">
            </div>
        </div>
        <script>
            window.generalSettings = {$generalSettingsJson};
            window.target_url      = "{$proxyUrlJs}";
            window.xfvv            = "{$formKeyJs}";
            window.store_url       = "{$storeUrlJs}";
            window.style_url       = "{$cssUrlJs}";
        </script>
        <script type="module" defer src="{$jsUrl}"></script>
    </td>
</tr>
HTML;

        $footerHtml = $this->_getFooterHtml($element);

        return $headerHtml . $body . $footerHtml;
    }

    /**
     * Force the fieldset to render expanded so the dashboard is always visible.
     */
    protected function _isCollapseState($element)
    {
        return true;
    }
}
