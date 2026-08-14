<?php
/**
 * Copyright © VarizPay. All rights reserved.
 */

declare(strict_types=1);

namespace Varizpay\Payment\Model;

use Magento\Framework\Api\AttributeValueFactory;
use Magento\Framework\Api\ExtensionAttributesFactory;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;
use Magento\Framework\UrlInterface;
use Magento\Payment\Helper\Data;
use Magento\Payment\Model\Method\AbstractMethod;
use Magento\Payment\Model\Method\Logger;
use Varizpay\Payment\Model\Config as VarizpayConfig;

/**
 * VarizPay redirect payment method.
 *
 * The customer is sent to the redirect controller after placing the order;
 * there the VarizPay payment link is created and the customer is redirected to
 * the payment URL.
 */
class PaymentMethod extends AbstractMethod
{
    public const CODE = 'varizpay';

    /** @var string */
    protected $_code = self::CODE;

    /** @var bool */
    protected $_isGateway = true;

    /** @var bool */
    protected $_isInitializeNeeded = false;

    /** @var bool */
    protected $_canOrder = false;

    /** @var bool */
    protected $_canAuthorize = false;

    /** @var bool */
    protected $_canCapture = false;

    /** @var bool */
    protected $_canCapturePartial = false;

    /** @var bool */
    protected $_canRefund = false;

    /** @var bool */
    protected $_canRefundInvoicePartial = false;

    /** @var bool */
    protected $_canVoid = false;

    /** @var bool */
    protected $_canUseInternal = false;

    /** @var bool */
    protected $_canUseCheckout = true;

    /** @var bool */
    protected $_canUseForMultishipping = false;

    /** @var bool */
    protected $_canFetchTransactionInfo = false;

    /** @var bool */
    protected $_canReviewPayment = false;

    /** @var UrlInterface */
    private $urlBuilder;

    /** @var VarizpayConfig */
    private $varizpayConfig;

    public function __construct(
        Context $context,
        Registry $registry,
        ExtensionAttributesFactory $extensionFactory,
        AttributeValueFactory $customAttributeFactory,
        Data $paymentData,
        ScopeConfigInterface $scopeConfig,
        Logger $logger,
        UrlInterface $urlBuilder,
        VarizpayConfig $varizpayConfig,
        AbstractResource $resource = null,
        AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct(
            $context,
            $registry,
            $extensionFactory,
            $customAttributeFactory,
            $paymentData,
            $scopeConfig,
            $logger,
            $resource,
            $resourceCollection,
            $data
        );

        $this->urlBuilder     = $urlBuilder;
        $this->varizpayConfig = $varizpayConfig;
    }

    /**
     * URL the customer is redirected to after placing the order.
     */
    public function getOrderPlaceRedirectUrl(): string
    {
        return $this->urlBuilder->getUrl('varizpay/payment/redirect');
    }
}
