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
        $errors = [];

        // Trim whitespace from string fields
        $input['title'] = isset($input['title']) ? trim($input['title']) : '';
        $input['question'] = isset($input['question']) ? trim($input['question']) : '';
        $input['answer'] = isset($input['answer']) ? trim($input['answer']) : '';
        $input['category'] = isset($input['category']) ? trim($input['category']) : '';

        // Validate required fields (after trimming)
        if (empty($input['title'])) {
            $errors[] = [
                'message' => __('FAQ "title" is required and cannot be empty or whitespace.'),
                'code' => 'EMPTY_FIELD',
                'field' => 'title'
            ];
        }
        if (empty($input['question'])) {
            $errors[] = [
                'message' => __('FAQ "question" is required and cannot be empty or whitespace.'),
                'code' => 'EMPTY_FIELD',
                'field' => 'question'
            ];
        }
        if (empty($input['answer'])) {
            $errors[] = [
                'message' => __('FAQ "answer" is required and cannot be empty or whitespace.'),
                'code' => 'EMPTY_FIELD',
                'field' => 'answer'
            ];
        }
        if (empty($input['category'])) {
            $errors[] = [
                'message' => __('FAQ "category" is required.'),
                'code' => 'EMPTY_FIELD',
                'field' => 'category'
            ];
        }

        // Validate max length
        if (!empty($input['title']) && mb_strlen($input['title']) > 255) {
            $errors[] = [
                'message' => __('FAQ "title" must not exceed 255 characters.'),
                'code' => 'MAX_LENGTH_EXCEEDED',
                'field' => 'title'
            ];
        }
        if (!empty($input['question']) && mb_strlen($input['question']) > 1000) {
            $errors[] = [
                'message' => __('FAQ "question" must not exceed 1000 characters.'),
                'code' => 'MAX_LENGTH_EXCEEDED',
                'field' => 'question'
            ];
        }
        if (!empty($input['answer']) && mb_strlen($input['answer']) > 5000) {
            $errors[] = [
                'message' => __('FAQ "answer" must not exceed 5000 characters.'),
                'code' => 'MAX_LENGTH_EXCEEDED',
                'field' => 'answer'
            ];
        }

        // Validate sort_order (must be non-negative)
        if (isset($input['sort_order']) && (int)$input['sort_order'] < 0) {
            $errors[] = [
                'message' => __('FAQ "sort_order" must be a non-negative number.'),
                'code' => 'INVALID_SORT_ORDER',
                'field' => 'sort_order'
            ];
        }

        // Return errors if validation failed
        if (!empty($errors)) {
            return ['faq' => null, 'user_errors' => $errors];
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
                'user_errors' => [],
            ];
        } catch (LocalizedException $e) {
            return [
                'faq' => null,
                'user_errors' => [
                    [
                        'message' => __('Could not create FAQ: %1', $e->getMessage()),
                        'code' => 'SAVE_ERROR',
                        'field' => null
                    ]
                ],
            ];
        }
    }
}
