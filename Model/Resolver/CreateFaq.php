<?php
declare(strict_types=1);

namespace Mage\PracticeGraphql\Model\Resolver;

use Mage\PracticeGraphql\Api\Data\FaqInterfaceFactory;
use Mage\PracticeGraphql\Api\FaqRepositoryInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

class CreateFaq implements ResolverInterface
{
    private FaqRepositoryInterface $faqRepository;
    private FaqInterfaceFactory $faqFactory;

    public function __construct(
        FaqRepositoryInterface $faqRepository,
        FaqInterfaceFactory $faqFactory
    ) {
        $this->faqRepository = $faqRepository;
        $this->faqFactory = $faqFactory;
    }

    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null
    ) {
        if (!isset($args['input']) || empty($args['input'])) {
            throw new GraphQlInputException(__('Input data is required.'));
        }

        $input = $args['input'];

        // Trim whitespace from string fields
        $input['title'] = isset($input['title']) ? trim($input['title']) : '';
        $input['question'] = isset($input['question']) ? trim($input['question']) : '';
        $input['answer'] = isset($input['answer']) ? trim($input['answer']) : '';
        $input['category'] = isset($input['category']) ? trim($input['category']) : '';

        // Validate required fields (after trimming)
        if (empty($input['title'])) {
            throw new GraphQlInputException(__('FAQ "title" is required and cannot be empty or whitespace.'));
        }
        if (empty($input['question'])) {
            throw new GraphQlInputException(__('FAQ "question" is required and cannot be empty or whitespace.'));
        }
        if (empty($input['answer'])) {
            throw new GraphQlInputException(__('FAQ "answer" is required and cannot be empty or whitespace.'));
        }
        if (empty($input['category'])) {
            throw new GraphQlInputException(__('FAQ "category" is required.'));
        }

        // Validate max length
        if (mb_strlen($input['title']) > 255) {
            throw new GraphQlInputException(__('FAQ "title" must not exceed 255 characters.'));
        }
        if (mb_strlen($input['question']) > 1000) {
            throw new GraphQlInputException(__('FAQ "question" must not exceed 1000 characters.'));
        }
        if (mb_strlen($input['answer']) > 5000) {
            throw new GraphQlInputException(__('FAQ "answer" must not exceed 5000 characters.'));
        }

        // Validate sort_order (must be non-negative)
        if (isset($input['sort_order']) && (int)$input['sort_order'] < 0) {
            throw new GraphQlInputException(__('FAQ "sort_order" must be a non-negative number.'));
        }

        try {
            $faq = $this->faqFactory->create();
            $faq->setTitle($input['title']);
            $faq->setQuestion($input['question']);
            $faq->setAnswer($input['answer']);
            $faq->setCategory($input['category']);
            $faq->setSortOrder((string)($input['sort_order'] ?? '0'));
            $faq->setIsActive(isset($input['is_active']) ? ($input['is_active'] ? '1' : '0') : '1');

            $savedFaq = $this->faqRepository->save($faq);

            return [
                'faq' => [
                    'faq_id'     => (int)$savedFaq->getFaqId(),
                    'title'      => $savedFaq->getTitle(),
                    'question'   => $savedFaq->getQuestion(),
                    'answer'     => $savedFaq->getAnswer(),
                    'category'   => $savedFaq->getCategory(),
                    'sort_order' => (int)$savedFaq->getSortOrder(),
                    'is_active'  => (bool)$savedFaq->getIsActive(),
                ],
                'message' => 'FAQ created successfully.',
            ];
        } catch (LocalizedException $e) {
            throw new GraphQlInputException(__('Could not create FAQ: %1', $e->getMessage()));
        }
    }
}
