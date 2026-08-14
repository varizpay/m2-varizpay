<?php
/**
 * Copyright © VarizPay. All rights reserved.
 */

declare(strict_types=1);

namespace Varizpay\Payment\Controller\Payment;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\Redirect as ResultRedirect;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use Varizpay\Payment\Model\PaymentMethod;
use Varizpay\Payment\Model\Config;
use Varizpay\Payment\Model\Transaction;
use Varizpay\Payment\Model\TransactionFactory;
use Varizpay\Payment\Service\ApiClient;

/**
 * Creates the VarizPay payment link for the just-placed order and redirects the
 * customer to the payment URL.
 */
class Redirect extends Action
{
    /** @var CheckoutSession */
    private $checkoutSession;

    /** @var CustomerSession */
    private $customerSession;

    /** @var OrderRepositoryInterface */
    private $orderRepository;

    /** @var Config */
    private $config;

    /** @var ApiClient */
    private $apiClient;

    /** @var TransactionFactory */
    private $transactionFactory;

    public function __construct(
        Context $context,
        CheckoutSession $checkoutSession,
        CustomerSession $customerSession,
        OrderRepositoryInterface $orderRepository,
        Config $config,
        ApiClient $apiClient,
        TransactionFactory $transactionFactory
    ) {
        parent::__construct($context);

        $this->checkoutSession   = $checkoutSession;
        $this->customerSession   = $customerSession;
        $this->orderRepository   = $orderRepository;
        $this->config            = $config;
        $this->apiClient         = $apiClient;
        $this->transactionFactory = $transactionFactory;
    }

    /**
     * Create the payment link and redirect the customer.
     */
    public function execute()
    {
        /** @var ResultRedirect $redirect */
        $redirect = $this->resultRedirectFactory->create();

        $order = $this->getOrder();
        if (null === $order) {
            $this->messageManager->addErrorMessage(__('Invalid order.'));
            return $redirect->setPath('checkout/cart');
        }

        if ('' === $this->config->getApiKey() || '' === $this->config->getBankId()) {
            $this->cancelOrder($order, __('VarizPay is not configured (API key or bank ID missing).'));
            $this->messageManager->addErrorMessage(__('VarizPay is not configured yet. Please contact the store administrator.'));
            return $redirect->setPath('checkout/cart');
        }

        $amount = (int)round($order->getGrandTotal() * $this->config->getAmountMultiplier());
        $orderId = 'm2-' . $order->getIncrementId();
        $callbackUrl = $this->_url->getUrl('varizpay/payment/callback', ['_secure' => true]);

        $result = $this->apiClient->createPayment($amount, $orderId, $callbackUrl);

        if (null === $result) {
            $this->cancelOrder($order, __('VarizPay could not create the payment link.'));
            $this->messageManager->addErrorMessage(__('VarizPay could not create the payment link. Please try again or use another payment method.'));
            return $redirect->setPath('checkout/cart');
        }

        /** @var Transaction $transaction */
        $transaction = $this->transactionFactory->create();
        $transaction->setData([
            'order_id'       => $order->getId(),
            'transaction_id' => $result['transaction_id'],
            'token'          => $result['token'] ?? '',
            'payable_amount' => (int)$result['payable_amount'],
            'status'         => 'pending',
        ]);
        $transaction->save();

        $order->addStatusHistoryComment(
            __('VarizPay payment link created. Payable amount: %1 Rial. Link: %2', $result['payable_amount'], $result['payment_url'])
        );
        $this->orderRepository->save($order);

        $redirect->setUrl($result['payment_url']);
        return $redirect;
    }

    /**
     * Load the order to redirect for.
     */
    private function getOrder(): ?Order
    {
        $orderId = (int)$this->getRequest()->getParam('order_id');
        if (!$orderId) {
            $lastOrder = $this->checkoutSession->getLastRealOrder();
            if ($lastOrder && $lastOrder->getId()) {
                $orderId = (int)$lastOrder->getId();
            }
        }

        if (!$orderId) {
            return null;
        }

        try {
            $order = $this->orderRepository->get($orderId);
        } catch (NoSuchEntityException $e) {
            return null;
        }

        if (!$order->getPayment()
            || $order->getPayment()->getMethod() !== PaymentMethod::CODE
            || Order::STATE_CANCELED === $order->getState()
        ) {
            return null;
        }

        // Registered customers must own the order; guest orders have no owner.
        $customerId = (int)$this->customerSession->getCustomerId();
        if ($order->getCustomerId() && (int)$order->getCustomerId() !== $customerId) {
            return null;
        }

        return $order;
    }

    /**
     * Cancel the order with a comment.
     */
    private function cancelOrder(Order $order, $comment): void
    {
        try {
            $order->registerCancellation($comment);
        } catch (\Exception $e) {
            $order->setState(Order::STATE_CANCELED, true, $comment);
        }
        $this->orderRepository->save($order);
    }
}
