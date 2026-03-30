<?php
declare(strict_types=1);

namespace Mage\PracticeGraphql\Model\Resolver\StoreConfig;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Store\Model\ScopeInterface;

class FaqEnabled implements ResolverInterface
{
    private ScopeConfigInterface $scopeConfig;

    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null
    ) {
        return $this->scopeConfig->isSetFlag(
            'faq/general/enabled',
            ScopeInterface::SCOPE_STORE,
            $context->getExtensionAttributes()->getStore()->getId()
        );
    }
}
