<?php
declare(strict_types=1);

namespace Mage\PracticeGraphql\Model\Resolver\GetFaq;

use Mage\PracticeGraphql\Model\Faq;
use Magento\Framework\GraphQl\Query\Resolver\IdentityInterface;

class Identity implements IdentityInterface
{
    public function getIdentities(array $resolvedData): array
    {
        $ids = [];
        if (!empty($resolvedData['faq_id'])) {
            $ids = [Faq::CACHE_TAG, sprintf('%s_%s', Faq::CACHE_TAG, $resolvedData['faq_id'])];
        }
        return $ids;
    }
}
