<?php
/**
 * Copyright © 2026 All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Mage\PracticeGraphql\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class Faq extends AbstractDb
{

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('mage_practicegraphql_faq', 'faq_id');
    }
}

