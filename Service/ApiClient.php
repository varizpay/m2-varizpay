<?php
/**
 * Copyright © VarizPay. All rights reserved.
 */

declare(strict_types=1);

namespace Varizpay\Payment\Service;

use Magento\Framework\HTTP\Client\Curl;
use Psr\Log\LoggerInterface;
use Varizpay\Payment\Model\Config;

/**
 * Thin client for the VarizPay REST API.
 */
class ApiClient
{
    /** @var Curl */
    private $curl;

    /** @var Config */
    private $config;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        Curl $curl,
        Config $config,
        LoggerInterface $logger
    ) {
        $this->curl    = $curl;
        $this->config  = $config;
        $this->logger  = $logger;
    }

    /**
     * Create a VarizPay payment link.
     *
     * @param int    $amount        Base amount in Rial.
     * @param string $orderId       Merchant order id.
     * @param string $callbackUrl   Callback URL receiving the payment result.
     * @return array|null Response body on success, null on any error.
     */
    public function createPayment(int $amount, string $orderId, string $callbackUrl): ?array
    {
        $apiKey = $this->config->getApiKey();
        $bankId = $this->config->getBankId();

        if ('' === $apiKey || '' === $bankId) {
            $this->logger->error('VarizPay is not configured (API key or bank ID missing).');
            return null;
        }

        $url  = $this->config->getApiBaseUrl() . '/v1/payments';
        $body = [
            'amount'          => $amount,
            'order_id'        => $orderId,
            'bank_account_id' => $bankId,
            'callback_url'    => $callbackUrl,
        ];

        try {
            $this->curl->setHeaders([
                'X-API-Key'    => $apiKey,
                'Content-Type' => 'application/json',
            ]);
            $this->curl->setOption(CURLOPT_RETURNTRANSFER, true);
            $this->curl->setOption(CURLOPT_TIMEOUT, 30);
            $this->curl->post($url, json_encode($body));

            $status = $this->curl->getStatus();
            $raw    = $this->curl->getBody();
        } catch (\Exception $e) {
            $this->logger->error('VarizPay API request failed: ' . $e->getMessage());
            return null;
        }

        $data = json_decode($raw, true);

        if ($status < 200 || $status >= 300 || !is_array($data) || empty($data['isSuccess'])) {
            $this->logger->error(
                'VarizPay create payment failed',
                ['status' => $status, 'response' => $raw]
            );
            return null;
        }

        return $data;
    }
}
