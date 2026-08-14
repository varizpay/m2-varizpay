# VarizPay Payment Module for Magento 2.4.x

[![Magento](https://img.shields.io/badge/Magento-2.4.x-orange?logo=magento)](https://business.adobe.com/products/magento/magento-commerce.html)
[![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?logo=php)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)
[![VarizPay](https://img.shields.io/badge/VarizPay-Payment%20Gateway-6C5CE7)](https://varizpay.com/)
[![GitHub release](https://img.shields.io/github/v/release/varizpay/m2-varizpay?include_prereleases\&label=release)](https://github.com/varizpay/m2-varizpay/releases)

A **VarizPay payment module for Magento 2.4.x** that enables merchants to accept and automatically verify bank transfer (card-to-card / کارت به کارت) payments through VarizPay.

The module creates a **unique VarizPay payment link for each Magento order**. After the customer completes the bank transfer, VarizPay verifies the transaction using bank SMS information and sends the final payment result to the Magento callback endpoint.

The Magento order is then updated automatically based on the verified payment result, without requiring customers to upload payment receipts.

> **Note:** This module is designed for Magento 2.4.x and follows Magento 2's native dependency injection, configuration, payment method, service, routing, and database schema architecture.

---

## ✨ Features

* 🔗 **Unique payment link per order**

  * Creates a dedicated VarizPay payment transaction for each order.
  * Redirects the customer to the generated VarizPay payment URL.

* ⚡ **Automatic payment verification**

  * VarizPay verifies eligible bank-transfer transactions automatically.
  * Customers do not need to upload payment receipts.

* 🔄 **Automatic order status updates**

  * Successful transactions move the order to the configured successful status.
  * Failed transactions are automatically cancelled.

* 🔐 **Encrypted credentials**

  * API Key is stored using Magento's encrypted configuration backend.
  * Bank ID is also stored encrypted.
  * Credentials are encrypted using Magento's deployment crypt key.

* 👁️ **Protected configuration fields**

  * API Key and Bank ID use Magento's `obscure` field type.
  * Sensitive values are not rendered back into the Magento Admin configuration form.

* 💰 **Rial / Toman support**

  * Supports stores using either Rial or Toman.
  * Configurable amount multiplier.

* 🏦 **Bank account selection**

  * Supports configuring the VarizPay `bank_id`.
  * The configured value is sent to the API as `bank_account_id`.

* 🔔 **Callback-based verification**

  * VarizPay sends the final transaction status to the Magento callback endpoint.
  * The module validates the transaction before updating the order.

* 🗃️ **Dedicated transaction storage**

  * Stores VarizPay transaction information in the `varizpay_transaction` table.

* 🧩 **Native Magento 2 architecture**

  * Uses Magento 2 dependency injection.
  * Uses Magento configuration APIs.
  * Uses Magento payment method architecture.
  * Uses declarative database schema.
  * Uses Magento frontend routing and UI components.

* 📦 **Composer installation**

  * Can be installed through Composer using the repository's VCS definition.

---

## 📋 Requirements

| Component                 | Requirement                                    |
| ------------------------- | ---------------------------------------------- |
| Magento                   | **2.4.x**                                      |
| PHP                       | Version required by your Magento 2.4.x release |
| VarizPay Merchant Account | Required                                       |
| Verified Bank Account     | Required                                       |
| Composer                  | Required for Composer installation             |
| HTTPS                     | **Strongly recommended**                       |

> Magento 2.4.x supports different PHP versions depending on the exact Magento release. Always verify the PHP requirement for your specific Magento version before installation.

---

# 📦 Installation

## Composer Installation

Navigate to your Magento root directory:

```bash
cd /path/to/magento2
```

Add the VarizPay repository:

```bash
composer config repositories.varizpay vcs https://github.com/varizpay/m2-varizpay
```

Install the module:

```bash
composer require varizpay/magento2-payment
```

Enable the module:

```bash
bin/magento module:enable Varizpay_Payment
```

Run Magento's database and module upgrade:

```bash
bin/magento setup:upgrade
```

Compile dependency injection:

```bash
bin/magento setup:di:compile
```

Deploy static content:

```bash
bin/magento setup:static-content:deploy
```

Flush Magento cache:

```bash
bin/magento cache:flush
```

### Complete Installation

The complete installation sequence is:

```bash
cd /path/to/magento2

composer config repositories.varizpay vcs https://github.com/varizpay/m2-varizpay
composer require varizpay/magento2-payment

bin/magento module:enable Varizpay_Payment
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento setup:static-content:deploy
bin/magento cache:flush
```

---

# ⚙️ Configuration

After installation, go to:

**Stores → Configuration → Sales → Payment Methods → VarizPay**

Configure the following settings:

| Setting                 | Description                                                                                                       |
| ----------------------- | ----------------------------------------------------------------------------------------------------------------- |
| **Enabled**             | Enables or disables the VarizPay payment method.                                                                  |
| **API Key**             | Your VarizPay merchant API key. Stored encrypted using Magento's crypt key.                                       |
| **Bank ID (`bank_id`)** | ID of your verified bank account registered in the VarizPay merchant panel. Sent to the API as `bank_account_id`. |
| **API Base URL**        | VarizPay API base URL. Defaults to `https://varizpay.com/api`.                                                    |
| **Amount Multiplier**   | Multiplier used to convert the Magento order amount to Rial.                                                      |
| **New Order Status**    | Status assigned to newly created orders.                                                                          |

---

## 🔑 API Key

Enter the API key generated for your VarizPay merchant account.

The API key is stored in Magento's:

```text
core_config_data
```

using Magento's encrypted configuration backend:

```text
Magento\Config\Model\Config\Backend\Encrypted
```

The configuration field uses the `obscure` frontend type, preventing the sensitive value from being displayed back in the Magento Admin form.

The encryption key is Magento's deployment crypt key:

```text
app/etc/env.php
```

Specifically:

```php
'crypt' => [
    'key' => '...'
]
```

The API Key is decrypted only when it is required for communication with the VarizPay API.

---

## 🏦 Bank ID

Enter the `bank_id` of your verified bank account registered in VarizPay.

The value is sent to the VarizPay API as:

```json
{
    "bank_account_id": "YOUR_BANK_ID"
}
```

The Bank ID is stored encrypted in Magento configuration and is not displayed in plain text in the Admin configuration form.

---

## 🌐 API Base URL

The default API base URL is:

```text
https://varizpay.com/api
```

Payment creation requests are sent to:

```text
https://varizpay.com/api/v1/payments
```

The API Base URL is configurable through Magento Admin.

---

## 💰 Amount Multiplier

VarizPay expects payment amounts in **Rial**.

| Magento Store Currency | Multiplier |
| ---------------------- | ---------: |
| Rial                   |        `1` |
| Toman                  |       `10` |

For example:

```text
Order total:        100,000 Toman
Amount multiplier:  10
VarizPay amount:    1,000,000 Rial
```

The amount sent to VarizPay is calculated as:

```text
Magento Order Total × Amount Multiplier
```

---

# 💳 Payment Flow

The complete payment process is:

```text
┌────────────────────────┐
│   Customer Checkout    │
└───────────┬────────────┘
            │
            ▼
┌────────────────────────┐
│ Magento Order Created  │
└───────────┬────────────┘
            │
            ▼
┌──────────────────────────────┐
│ VarizPay Payment API         │
│ POST /v1/payments            │
└───────────┬──────────────────┘
            │
            ▼
┌──────────────────────────────┐
│ Unique Payment URL Created   │
└───────────┬──────────────────┘
            │
            ▼
┌──────────────────────────────┐
│ Customer → VarizPay Payment  │
└───────────┬──────────────────┘
            │
            ▼
┌──────────────────────────────┐
│ Bank Transfer / Card-to-Card │
└───────────┬──────────────────┘
            │
            ▼
┌──────────────────────────────┐
│ VarizPay Verifies Bank SMS   │
└───────────┬──────────────────┘
            │
            ▼
┌──────────────────────────────┐
│ VarizPay Callback            │
│ POST /varizpay/payment/      │
│ callback                     │
└───────────┬──────────────────┘
            │
            ▼
┌──────────────────────────────┐
│ Magento Transaction Check    │
└───────────┬──────────────────┘
            │
       ┌────┴─────┐
       ▼          ▼
   SUCCESS      FAILURE
       │          │
       ▼          ▼
  Processing   Cancelled
```

## Step-by-Step

### 1. Customer selects VarizPay

The customer selects **VarizPay** as the payment method during checkout.

### 2. Magento creates the order

Magento creates the order and generates its increment ID.

The module uses the following order identifier when creating the VarizPay transaction:

```text
m2-{increment_id}
```

For example:

```text
Magento increment ID:
100000123

VarizPay order ID:
m2-100000123
```

### 3. Payment transaction is created

The module sends:

```http
POST /v1/payments
```

The request contains:

```text
amount
order_id
bank_account_id
callback_url
```

and authenticates using:

```http
X-API-Key: YOUR_API_KEY
```

### 4. Transaction is stored

After a successful payment creation request, the module stores the transaction information in:

```text
varizpay_transaction
```

### 5. Customer is redirected

The customer is redirected to the `payment_url` returned by VarizPay.

### 6. Customer completes payment

The customer completes the bank transfer using the VarizPay payment page.

### 7. VarizPay verifies the transaction

VarizPay verifies the corresponding bank transaction using bank SMS information.

No payment receipt upload is required.

### 8. VarizPay sends the callback

After the payment reaches a final state, VarizPay sends the transaction result to:

```text
https://your-store.com/varizpay/payment/callback
```

### 9. Magento validates the callback

The module identifies the transaction using the VarizPay `transaction_id`.

It then validates the reported amount against the stored:

```text
payable_amount
```

### 10. Magento updates the order

For a valid successful transaction:

```text
Order → Processing
```

For a failed transaction:

```text
Order → Cancelled
```

---

# 🔔 Callback

The module exposes the following callback endpoint:

```text
/varizpay/payment/callback
```

For example:

```text
https://example.com/varizpay/payment/callback
```

VarizPay sends a POST request to this endpoint when the payment reaches its final state.

The module uses the callback information to:

1. Locate the stored VarizPay transaction.
2. Identify the associated Magento order.
3. Validate the transaction ID.
4. Validate the payment amount.
5. Determine the final payment status.
6. Update the Magento order accordingly.

---

# 🔐 Security

The module uses Magento's native encryption mechanism for sensitive configuration values.

## Credential Storage

The following values are stored encrypted:

* VarizPay API Key
* VarizPay Bank ID

They are stored in:

```text
core_config_data
```

using:

```text
Magento\Config\Model\Config\Backend\Encrypted
```

The encryption key is obtained from:

```text
app/etc/env.php
```

using:

```php
'crypt' => [
    'key' => '...'
]
```

## Configuration Field Protection

The API Key and Bank ID fields use Magento's:

```text
obscure
```

field type.

Consequently, the sensitive values are not rendered back into the Admin configuration form.

The credentials are decrypted through Magento's `EncryptorInterface` only when required for an API request.

> **Important:** Protect `app/etc/env.php` and your Magento deployment crypt key. Changing or losing the crypt key can make previously encrypted configuration values impossible to decrypt.

## HTTPS

HTTPS should be used for all production Magento installations.

The callback URL should also be accessible over HTTPS:

```text
https://your-store.com/varizpay/payment/callback
```

---

# 🗄️ Database

The module uses Magento 2's **declarative database schema**.

The transaction table is:

```text
varizpay_transaction
```

The schema is defined in:

```text
etc/db_schema.xml
```

The corresponding whitelist is maintained in:

```text
etc/db_schema_whitelist.json
```

The transaction table stores the information required to associate VarizPay transactions with Magento orders and validate callbacks.

---

# 📁 Module Structure

```text
Varizpay/
└── Payment/
    ├── registration.php
    ├── composer.json
    │
    ├── etc/
    │   ├── module.xml
    │   ├── config.xml
    │   ├── system.xml
    │   ├── db_schema.xml
    │   ├── db_schema_whitelist.json
    │   │
    │   └── frontend/
    │       └── routes.xml
    │
    ├── Model/
    │   ├── Config.php
    │   ├── PaymentMethod.php
    │   ├── Transaction.php
    │   └── ResourceModel/
    │       ├── Transaction.php
    │       └── Transaction/
    │           └── Collection.php
    │
    ├── Service/
    │   └── ApiClient.php
    │
    ├── Controller/
    │   └── Payment/
    │       ├── Redirect.php
    │       └── Callback.php
    │
    └── view/
        └── frontend/
            ├── layout/
            │   └── checkout_index_index.xml
            │
            ├── web/
            │   ├── js/
            │   │   └── view/
            │   │       └── payment/
            │   │           └── method-renderer/
            │   │               └── varizpay.js
            │   │
            │   └── template/
            │       └── payment/
            │           └── varizpay.html
```

## File Responsibilities

| File                                             | Purpose                                            |
| ------------------------------------------------ | -------------------------------------------------- |
| `registration.php`                               | Registers the Magento 2 module                     |
| `composer.json`                                  | Composer package definition                        |
| `etc/module.xml`                                 | Module declaration and setup version               |
| `etc/config.xml`                                 | Default configuration values                       |
| `etc/system.xml`                                 | Magento Admin payment configuration                |
| `etc/frontend/routes.xml`                        | Frontend routes                                    |
| `etc/db_schema.xml`                              | Declarative database schema                        |
| `etc/db_schema_whitelist.json`                   | Database schema whitelist                          |
| `Model/Config.php`                               | Configuration access and credential decryption     |
| `Model/PaymentMethod.php`                        | VarizPay payment method implementation             |
| `Model/Transaction.php`                          | VarizPay transaction model                         |
| `Model/ResourceModel/Transaction.php`            | Transaction resource model                         |
| `Model/ResourceModel/Transaction/Collection.php` | Transaction collection                             |
| `Service/ApiClient.php`                          | VarizPay API client                                |
| `Controller/Payment/Redirect.php`                | Creates payment transaction and redirects customer |
| `Controller/Payment/Callback.php`                | Receives VarizPay payment result                   |
| `checkout_index_index.xml`                       | Checkout layout integration                        |
| `varizpay.js`                                    | Magento checkout payment renderer                  |
| `varizpay.html`                                  | VarizPay checkout template                         |

---

# 🧪 Troubleshooting

## VarizPay does not appear during checkout

Check:

1. The module is enabled:

   ```bash
   bin/magento module:status Varizpay_Payment
   ```

2. The payment method is enabled in:

   **Stores → Configuration → Sales → Payment Methods**

3. Magento cache has been flushed:

   ```bash
   bin/magento cache:flush
   ```

4. Static content has been deployed:

   ```bash
   bin/magento setup:static-content:deploy
   ```

5. Dependency injection has been compiled:

   ```bash
   bin/magento setup:di:compile
   ```

6. The module is compatible with your Magento 2.4.x release and PHP version.

---

## API Requests Fail

Verify:

* API Key
* Bank ID
* API Base URL
* Server connectivity
* DNS resolution
* SSL certificate
* PHP cURL support
* Magento outbound network access

---

## Callback Is Not Received

Verify that:

* Your Magento installation is publicly accessible.
* The callback URL is reachable from VarizPay.
* HTTPS is correctly configured.
* Magento frontend routing is working.
* Your web server is not blocking POST requests.
* WAF/CDN rules are not blocking the callback.
* The callback URL is correctly configured when creating the VarizPay payment.

The callback endpoint is:

```text
/varizpay/payment/callback
```

---

## Payment Succeeds but Order Is Not Updated

Check:

* Magento logs.
* VarizPay callback logs.
* `varizpay_transaction`.
* The VarizPay `transaction_id`.
* The callback amount.
* The stored `payable_amount`.
* The final payment status returned by VarizPay.

The callback amount must match the stored transaction amount before the order is updated.

---

# 🛠️ Development

Clone the repository:

```bash
git clone https://github.com/varizpay/m2-varizpay.git
```

Install dependencies:

```bash
composer install
```

The module follows Magento 2's standard module structure and uses:

* Dependency Injection
* Service contracts where applicable
* Declarative schema
* Magento configuration
* Magento payment method architecture
* Magento frontend routes
* RequireJS/Knockout checkout integration

---

# 🚀 Production Recommendations

Before deploying to production:

* Use **HTTPS**.
* Keep `app/etc/env.php` private.
* Never commit API credentials to Git.
* Do not commit production configuration containing secrets.
* Keep Magento and its dependencies updated within the supported 2.4.x release line.
* Restrict Magento Admin access.
* Verify PHP compatibility with your exact Magento version.
* Test successful, failed, and expired payment scenarios.
* Verify the callback endpoint from an external network.
* Configure appropriate web server, WAF, and CDN rules.
* Maintain regular Magento database and filesystem backups.

---

# 🧩 Magento Compatibility

This extension targets the **Magento 2.4.x** architecture.

For the exact Magento 2.4.x version you are running, verify the corresponding:

* PHP version
* Composer version
* Magento framework requirements
* Elasticsearch/OpenSearch requirements
* Database requirements

before deployment.

---

# 📄 License

This project is licensed under the **MIT License**.

See the [`LICENSE`](LICENSE) file for the complete license text.

---

# 🏦 About VarizPay

**VarizPay** provides automated bank-transfer payment verification infrastructure for online businesses.

Instead of requiring customers to manually upload payment receipts, VarizPay verifies eligible bank transactions and provides an automated confirmation mechanism that can be integrated into e-commerce platforms.

For more information:

**https://varizpay.com**

---

# ⭐ Support

If you encounter a bug or integration issue, please open an issue in this repository:

**https://github.com/varizpay/m2-varizpay/issues**

When reporting an issue, include:

* Magento version
* PHP version
* VarizPay module version
* Relevant Magento logs
* Error messages
* Steps to reproduce the issue

**Never include your API Key, Bank ID, customer information, or other sensitive credentials in GitHub issues.**

---

## 📌 Repository

**GitHub:**
https://github.com/varizpay/m2-varizpay

**Website:**
https://varizpay.com
