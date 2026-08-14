# VarizPay Payment Module for Magento 2.4.x

Adds a VarizPay payment method to Magento 2.4.x. A unique VarizPay payment link
is created for each order at checkout; when VarizPay verifies the bank transfer
it posts the final result to the module's callback URL and the order is updated
accordingly.

## Installation (Composer)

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

## Configuration

Go to **Stores → Configuration → Sales → Payment Methods**, find the **VarizPay**
group and set:

| Field             | Description                                                                  |
|-------------------|------------------------------------------------------------------------------|
| Enabled           | Turn the gateway on.                                                         |
| API Key           | Your VarizPay merchant API key (stored encrypted with the Magento crypt key).|
| Bank ID (bank_id) | The ID of your verified bank account in the VarizPay panel. Sent to the API as `bank_account_id` (stored encrypted). |
| API Base URL      | Defaults to `https://varizpay.com/api`. The link is created at `{base}/v1/payments`. |
| Amount multiplier | Order total × multiplier = amount sent to VarizPay in Rial. Use `1` for Rial, `10` for Toman. |
| New Order Status  | Status applied to new orders.                                                |

The API Key and Bank ID are stored in `core_config_data` encrypted with the
Magento deployment crypt key (`app/etc/env.php` → `crypt/key`) via the
`Magento\Config\Model\Config\Backend\Encrypted` backend model. The field type is
`obscure`, so the stored value is never rendered back into the admin form. They
are decrypted (`EncryptorInterface`) only when a request is sent to the VarizPay
API.

## Payment flow

1. Customer checks out with VarizPay and the order is placed.
2. The customer is sent to `varizpay/payment/redirect`, which calls
   `POST https://varizpay.com/api/v1/payments` with:
   - `amount` (Rial), `order_id` (`m2-{increment_id}`), `bank_account_id`,
     `callback_url`, and the `X-API-Key` header.
3. On success the transaction is stored in the `varizpay_transaction` table and
   the customer is redirected to `payment_url`.
4. When the payment status is final, VarizPay POSTs the result to
   `https://your-store.com/varizpay/payment/callback`. The module matches the
   order via `transaction_id`, verifies the reported `amount` against the stored
   `payable_amount`, and sets the order to **Processing** (success) or cancels
   it (failure).

## Files

```
registration.php
composer.json
etc/module.xml                 Module declaration + setup version
etc/config.xml                 Default config values
etc/system.xml                 Admin settings (encrypted api_key/bank_id)
etc/frontend/routes.xml        varizpay frontend routes
etc/db_schema.xml              varizpay_transaction table
etc/db_schema_whitelist.json
Model/Config.php               Config accessors (decrypt)
Model/PaymentMethod.php        Payment method (redirect)
Model/Transaction.php          Transaction model
Model/ResourceModel/Transaction.php
Model/ResourceModel/Transaction/Collection.php
Service/ApiClient.php          API client
Controller/Payment/Redirect.php   Create link + redirect
Controller/Payment/Callback.php   Receive payment result + update order
view/frontend/layout/checkout_index_index.xml
view/frontend/web/js/view/payment/method-renderer/varizpay.js
view/frontend/web/template/payment/varizpay.html
```
