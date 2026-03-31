<?php
declare(strict_types=1);

namespace Mage\PracticeGraphql\Model\Resolver\GetFaqList;

use Mage\PracticeGraphql\Model\Faq;
use Magento\Framework\GraphQl\Query\Resolver\IdentityInterface;

class Identity implements IdentityInterface
{
    public function getIdentities(array $resolvedData): array
    {
        $ids = [];
        $items = $resolvedData['items'] ?? [];

        foreach ($items as $item) {
            if (is_array($item) && !empty($item['faq_id'])) {
                $ids[] = sprintf('%s_%s', Faq::CACHE_TAG, $item['faq_id']);
            }
        }

        if (!empty($ids)) {
            array_unshift($ids, Faq::CACHE_TAG);
        }

        return $ids;
    }
}
