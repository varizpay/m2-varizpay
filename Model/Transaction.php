<?php
/**
 * Copyright © VarizPay. All rights reserved.
 */

declare(strict_types=1);

namespace Varizpay\Payment\Model;

use Magento\Framework\Model\AbstractModel;
use Varizpay\Payment\Model\ResourceModel\Transaction as TransactionResource;

/**
 * Maps a VarizPay transaction to the Magento order.
 */
class Transaction extends AbstractModel
{
    protected function _construct(): void
    {
        $this->_init(TransactionResource::class);
    }
}
