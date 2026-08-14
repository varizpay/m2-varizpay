<?php
/**
 * Copyright © VarizPay. All rights reserved.
 */

declare(strict_types=1);

namespace Varizpay\Payment\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class Transaction extends AbstractDb
{
    protected function _construct(): void
    {
        $this->_init('varizpay_transaction', 'entity_id');
    }
}
