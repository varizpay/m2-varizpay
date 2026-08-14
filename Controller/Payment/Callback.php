<?php
/**
 * Copyright © VarizPay. All rights reserved.
 */

declare(strict_types=1);

namespace Varizpay\Payment\Controller\Payment;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\App\ResponseInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use Psr\Log\LoggerInterface;
use Varizpay\Payment\Model\Transaction;
use Varizpay\Payment\Model\TransactionFactory;

/**
 * Receives the final payment result POSTed by VarizPay to the callback URL,
 * matches it to the order via the stored transaction and updates the order.
 */
class Callback extends Action
{
    /** @var TransactionFactory */
    private $transactionFactory;

    /** @var OrderRepositoryInterface */
    private $orderRepository;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        Context $context,
        TransactionFactory $transactionFactory,
        OrderRepositoryInterface $orderRepository,
        LoggerInterface $logger
    ) {
        parent::__construct($context);

        $this->transactionFactory = $transactionFactory;
        $this->orderRepository    = $orderRepository;
        $this->logger             = $logger;
    }

    /**
     * Handle the VarizPay payment callback.
     */
    public function execute(): ResponseInterface
    {
        $response = $this->getResponse();
        $response->setHeader('Content-Type', 'application/json');

        $data = json_decode($this->getRequest()->getContent(), true);

        if (!is_array($data) || empty($data['transaction_id'])) {
            $this->logger->warning('VarizPay callback received without a transaction_id.');
            return $this->respond(['ok' => false, 'error' => 'invalid payload']);
        }

        /** @var Transaction $transaction */
        $transaction = $this->transactionFactory->create()
            ->load((string)$data['transaction_id'], 'transaction_id');

        if (!$transaction->getId()) {
            $this->logger->warning('VarizPay callback for unknown transaction: ' . $data['transaction_id']);
            return $this->respond(['ok' => false, 'error' => 'unknown transaction']);
        }

        try {
            $order = $this->orderRepository->get((int)$transaction->getOrderId());
        } catch (NoSuchEntityException $e) {
            $this->logger->warning('VarizPay callback order not found: ' . $transaction->getOrderId());
            return $this->respond(['ok' => false, 'error' => 'order not found']);
        }

        $isSuccess = !empty($data['isSuccess']);
        $amount    = (int)($data['amount'] ?? 0);
        $expected  = (int)$transaction->getPayableAmount();

        if ($expected > 0 && $amount !== $expected) {
            $order->addStatusHistoryComment(
                __('VarizPay callback ignored: amount mismatch (received %1, expected %2).', $amount, $expected)
            );
            $this->orderRepository->save($order);
            $this->logger->warning('VarizPay amount mismatch for transaction ' . $data['transaction_id']);
            return $this->respond(['ok' => false, 'error' => 'amount mismatch']);
        }

        if ($isSuccess) {
            $depositMsg = (string)($data['depositMsg'] ?? '');
            $note = __('VarizPay payment verified. Payable amount: %1 Rial.', $amount);
            if ('' !== $depositMsg) {
                $note .= "\n" . __('Bank SMS: %1', $depositMsg);
            }

            $order->setState(Order::STATE_PROCESSING);
            $order->addStatusHistoryComment($note);
            $transaction->setStatus('completed')->save();
        } else {
            $error   = (string)($data['error'] ?? '');
            $details = (string)($data['details'] ?? '');
            $note    = __('VarizPay payment failed: %1 %2', $error, $details);

            try {
                $order->registerCancellation($note);
            } catch (\Exception $e) {
                $order->setState(Order::STATE_CANCELED, true, $note);
            }
            $transaction->setStatus('failed')->save();
        }

        $this->orderRepository->save($order);

        return $this->respond(['ok' => true]);
    }

    /**
     * Write a JSON response.
     */
    private function respond(array $payload): ResponseInterface
    {
        $this->getResponse()->setBody(json_encode($payload));
        return $this->getResponse();
    }
}
