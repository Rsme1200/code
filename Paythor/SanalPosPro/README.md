# Paythor SanalPos Pro — Magento 2 Payment Gateway

A Magento 2 payment module that integrates the **Paythor SanalPos Pro** payment infrastructure using Magento's official **Gateway API** standards (`Magento\Payment\Model\Method\Adapter`, `CommandPool`, `BuilderInterface`, `ValidatorPool`). The module renders a secure payment iframe at checkout and manages the full payment lifecycle: authorize, capture, and refund.

---

## Requirements

| Requirement | Version |
|---|---|
| PHP | `~8.1`, `~8.2`, or `~8.3` |
| Magento Open Source / Adobe Commerce | `2.4.6` or higher |
| Eticsoft PaythorClient SDK | `^1.0` (`Eticsoft_PaythorClient`) |

---

## Installation

### Manual installation (recommended for development)

1. Copy both modules into your Magento installation:

```bash
cp -r Paythor/SanalPosPro  <magento-root>/app/code/Paythor/SanalPosPro
cp -r Eticsoft/PaythorClient <magento-root>/app/code/Eticsoft/PaythorClient
```

2. Run the standard Magento setup commands:

```bash
php bin/magento module:enable Eticsoft_PaythorClient Paythor_SanalPosPro
php bin/magento setup:upgrade
php bin/magento setup:di:compile
php bin/magento setup:static-content:deploy -f
php bin/magento cache:flush
```

### Composer installation

```bash
composer require paythor/module-sanalpospro
php bin/magento setup:upgrade
php bin/magento setup:di:compile
php bin/magento setup:static-content:deploy -f
php bin/magento cache:flush
```

---

## Configuration

### Step 1 — Obtain your API credentials

1. Log in to your **Paythor Dashboard** at [sanalpospro.com](https://sanalpospro.com).
2. Navigate to **Settings > API Keys**.
3. Copy your **Public Key** and **Private Key**.

> Your keys are generated per merchant account. Keep the Private Key confidential — it is stored encrypted in Magento's database.

### Step 2 — Connect your account in Magento Admin

Navigate to **Stores → Paythor → Connect Account** in the left sidebar. The connection wizard will validate your credentials against the Paythor API and save the Public Key, Private Key, and App ID automatically.

Alternatively, you can enter credentials manually:

1. Go to **Stores > Configuration > Sales > Payment Methods**.
2. Expand the **Paythor SanalPos Pro** section.
3. Set **Enabled** to `Yes`.
4. Enter your **Public Key** and **Private Key**.
5. Configure the remaining options (see table below).
6. Click **Save Config** and flush the cache:

```bash
php bin/magento cache:flush
```

### Configuration reference

| Field | Description | Default |
|---|---|---|
| Enabled | Activate the payment method at checkout | No |
| Title | Label shown to customers at checkout | Credit / Debit Card (Paythor SanalPos Pro) |
| Public Key | Paythor API public key (stored encrypted) | — |
| Private Key | Paythor API private key (stored encrypted) | — |
| Magento App ID | Auto-configured (105) during connection | 105 |
| Sandbox Mode | Use the Paythor sandbox endpoint for testing | Yes |
| Payment Action | `Authorize Only` or `Authorize and Capture` | Authorize and Capture |
| New Order Status | Order status assigned after payment initiation | Pending Payment |
| Payment from Applicable Countries | Restrict to specific countries | All Countries |
| Sort Order | Position in the checkout payment method list | — |
| Debug Logging | Log API traffic to `var/log/paythor_sanalpospro.log` | No |

---

## Key Features

- **Magento Gateway API compliant** — built on `Magento\Payment\Model\Method\Adapter` with a full `CommandPool` (`create_payment`, `authorize`), `ValueHandlerPool`, and `ValidatorPool`. No deprecated `AbstractMethod` inheritance.
- **Encrypted credentials** — Public Key and Private Key are stored using `Magento\Config\Model\Config\Backend\Encrypted` (AES-256). Plain-text values are never written to `core_config_data`.
- **Hybrid iframe flow** — The Paythor payment form renders inside a sandboxed iframe at checkout. The order is only created after the customer completes payment, preventing orphaned orders.
- **Full payment lifecycle** — Supports Authorize, Capture, and Refund operations through the Gateway command layer.
- **Dedicated logging** — All API traffic and payment events are written to `var/log/paythor_sanalpospro.log` when debug logging is enabled, completely separate from the Magento system log.
- **Webhook support** — Paythor can push payment status updates to `{base_url}paythor/webhook/notify`. Configure this URL in your Paythor Dashboard.
- **Cron-based capture recovery** — A scheduled job captures any payments that were initiated but not confirmed due to network interruptions.

---

## Webhook Configuration

In your Paythor Dashboard, set the webhook URL to:

```
https://your-magento-store.com/paythor/webhook/notify
```

The webhook endpoint verifies the request signature and updates the order status accordingly.

---

## Running Unit Tests

The module ships with PHPUnit unit tests covering the Gateway configuration reader, request builder, and response validator.

### Prerequisites

Ensure PHPUnit is available via Magento's test suite:

```bash
cd <magento-root>
composer require --dev phpunit/phpunit
```

### Run all module tests

```bash
vendor/bin/phpunit app/code/Paythor/SanalPosPro/Gateway/Test/Unit/
```

### Run tests for a specific class

```bash
# Gateway Config reader
vendor/bin/phpunit app/code/Paythor/SanalPosPro/Gateway/Test/Unit/Config/ConfigTest.php

# Authorize request builder
vendor/bin/phpunit app/code/Paythor/SanalPosPro/Gateway/Test/Unit/Request/AuthorizeRequestTest.php

# Response validator (success + failure scenarios)
vendor/bin/phpunit app/code/Paythor/SanalPosPro/Gateway/Test/Unit/Validator/ResponseValidatorTest.php
```

### Run with verbose output

```bash
vendor/bin/phpunit --testdox app/code/Paythor/SanalPosPro/Gateway/Test/Unit/
```

---

## Module Structure

```
Paythor/SanalPosPro/
├── Console/Command/          # Cron command: capture initiated payments
├── Controller/
│   ├── Payment/              # Create, Callback, Confirm controllers
│   └── Webhook/              # Notify controller
├── Gateway/
│   ├── Config/Config.php     # Typed config reader (Gateway API layer)
│   ├── Http/
│   │   ├── Client/PaythorClient.php   # Eticsoft SDK caller
│   │   └── TransferFactory.php
│   ├── Request/
│   │   ├── AuthorizeRequest.php       # Order-based authorize builder
│   │   └── CreatePaymentBuilder.php   # Quote-based payment builder
│   ├── Response/
│   │   └── CreatePaymentHandler.php   # Extracts iframe HTML + transaction ID
│   ├── Test/Unit/                     # PHPUnit unit tests
│   └── Validator/
│       └── ResponseValidator.php      # Validates API response structure
├── Model/
│   ├── Api/PaythorAdapter.php         # Legacy adapter (migration in progress)
│   ├── Config/PaymentConfig.php       # Admin-layer config + credential save
│   └── Order/PaymentStateManager.php  # markPaid / markFailed / markRefunded
├── etc/
│   ├── adminhtml/system.xml           # Admin configuration UI
│   ├── config.xml                     # Default configuration values
│   ├── crontab.xml                    # Scheduled capture job
│   ├── di.xml                         # Dependency injection + Gateway wiring
│   ├── module.xml
│   └── payment.xml
├── composer.json
├── LICENSE.txt
├── README.md
└── registration.php
```

---

## Support

For issues related to this module, open a ticket via your Paythor merchant account or contact [support@sanalpospro.com](mailto:support@sanalpospro.com).

---

## License

This module is licensed under the [Open Software License 3.0 (OSL-3.0)](LICENSE.txt).
