<?php
/**
 * Copyright © 2026 All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Mage\PracticeGraphql\Model\ResourceModel\Faq;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

class Collection extends AbstractCollection
{

    /**
     * @inheritDoc
     */
    protected $_idFieldName = 'faq_id';

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init(
            \Mage\PracticeGraphql\Model\Faq::class,
            \Mage\PracticeGraphql\Model\ResourceModel\Faq::class
        );
    }
}

