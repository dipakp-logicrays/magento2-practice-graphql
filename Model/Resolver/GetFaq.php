<?php
declare(strict_types=1);

namespace Mage\PracticeGraphql\Model\Resolver;

use Mage\PracticeGraphql\Api\FaqRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

class GetFaq implements ResolverInterface
{
    private FaqRepositoryInterface $faqRepository;

    public function __construct(FaqRepositoryInterface $faqRepository)
    {
        $this->faqRepository = $faqRepository;
    }

    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null
    ) {
        if (!isset($args['id'])) {
            throw new GraphQlInputException(__('FAQ "id" is required.'));
        }

        if ((int)$args['id'] <= 0) {
            throw new GraphQlInputException(__('FAQ "id" must be a positive number.'));
        }

        try {
            $faq = $this->faqRepository->get((string)$args['id']);
        } catch (NoSuchEntityException $e) {
            throw new GraphQlNoSuchEntityException(
                __('FAQ with ID "%1" does not exist.', $args['id']),
                $e
            );
        }

        // Check if FAQ is active
        if (!(bool)$faq->getIsActive()) {
            throw new GraphQlNoSuchEntityException(
                __('FAQ with ID "%1" is not available.', $args['id'])
            );
        }

        return [
            'faq_id'     => (int)$faq->getFaqId(),
            'title'      => $faq->getTitle(),
            'question'   => $faq->getQuestion(),
            'answer'     => $faq->getAnswer(),
            'category'   => $faq->getCategory(),
            'sort_order' => (int)$faq->getSortOrder(),
            'is_active'  => (bool)$faq->getIsActive(),
        ];
    }
}
