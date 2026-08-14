<?php
/**
 * Copyright © VarizPay. All rights reserved.
 */

declare(strict_types=1);

namespace Varizpay\Payment\Model\ResourceModel\Transaction;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Varizpay\Payment\Model\ResourceModel\Transaction;
use Varizpay\Payment\Model\Transaction as TransactionModel;

class Collection extends AbstractCollection
{
    protected function _construct(): void
    {
        $this->_init(TransactionModel::class, Transaction::class);
    }
}
