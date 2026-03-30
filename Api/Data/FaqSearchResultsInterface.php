<?php
/**
 * Copyright © 2026 All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Mage\PracticeGraphql\Api\Data;

interface FaqSearchResultsInterface extends \Magento\Framework\Api\SearchResultsInterface
{

    /**
     * Get Faq list.
     * @return \Mage\PracticeGraphql\Api\Data\FaqInterface[]
     */
    public function getItems();

    /**
     * Set title list.
     * @param \Mage\PracticeGraphql\Api\Data\FaqInterface[] $items
     * @return $this
     */
    public function setItems(array $items);
}

