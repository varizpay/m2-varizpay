<?php
/**
 * Copyright © VarizPay. All rights reserved.
 */

declare(strict_types=1);

namespace Varizpay\Payment\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * VarizPay configuration accessors.
 *
 * The API key and bank ID are stored in core_config_data encrypted with the
 * Magento deployment crypt key (via the Encrypted backend model) and are
 * decrypted here only when a request is sent to the VarizPay API.
 */
class Config
{
    public const CONFIG_ACTIVE     = 'payment/varizpay/active';
    public const CONFIG_API_KEY    = 'payment/varizpay/api_key';
    public const CONFIG_BANK_ID    = 'payment/varizpay/bank_id';
    public const CONFIG_API_BASE   = 'payment/varizpay/api_base_url';
    public const CONFIG_MULTIPLIER = 'payment/varizpay/amount_multiplier';

    public const DEFAULT_API_BASE_URL = 'https://varizpay.com/api';

    /** @var ScopeConfigInterface */
    private $scopeConfig;

    /** @var EncryptorInterface */
    private $encryptor;

    public function __construct(
        ScopeConfigInterface $scopeConfig,
        EncryptorInterface $encryptor
    ) {
        $this->scopeConfig = $scopeConfig;
        $this->encryptor   = $encryptor;
    }

    /**
     * Whether the gateway is enabled.
     */
    public function isActive(): bool
    {
        return (bool)$this->scopeConfig->getValue(
            self::CONFIG_ACTIVE,
            ScopeInterface::SCOPE_WEBSITE
        );
    }

    /**
     * Decrypted API key.
     */
    public function getApiKey(): string
    {
        return $this->decrypt(self::CONFIG_API_KEY);
    }

    /**
     * Decrypted bank id (sent to the API as bank_account_id).
     */
    public function getBankId(): string
    {
        return $this->decrypt(self::CONFIG_BANK_ID);
    }

    /**
     * API base URL with trailing slash trimmed.
     */
    public function getApiBaseUrl(): string
    {
        $url = (string)$this->scopeConfig->getValue(
            self::CONFIG_API_BASE,
            ScopeInterface::SCOPE_WEBSITE
        );

        if ('' === $url) {
            $url = self::DEFAULT_API_BASE_URL;
        }

        return rtrim($url, '/');
    }

    /**
     * Amount multiplier (Rial vs Toman).
     */
    public function getAmountMultiplier(): float
    {
        $multiplier = (float)$this->scopeConfig->getValue(
            self::CONFIG_MULTIPLIER,
            ScopeInterface::SCOPE_WEBSITE
        );

        return $multiplier > 0 ? $multiplier : 1.0;
    }

    /**
     * Read and decrypt a config value.
     */
    private function decrypt(string $path): string
    {
        $value = (string)$this->scopeConfig->getValue($path, ScopeInterface::SCOPE_WEBSITE);

        if ('' === $value) {
            return '';
        }

        try {
            return $this->encryptor->decrypt($value);
        } catch (\Exception $e) {
            return '';
        }
    }
}
