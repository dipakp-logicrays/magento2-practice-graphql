<?php
declare(strict_types=1);

namespace Mage\PracticeGraphql\Model\Resolver;

use Mage\PracticeGraphql\Api\FaqRepositoryInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

class UpdateFaq implements ResolverInterface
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

        $errors = [];

        // Validate ID is a positive number
        if ((int)$args['id'] <= 0) {
            $errors[] = [
                'message' => __('FAQ "id" must be a positive number.'),
                'code' => 'INVALID_ID',
                'field' => 'id'
            ];
            return ['faq' => null, 'user_errors' => $errors];
        }

        if (!isset($args['input']) || empty($args['input'])) {
            $errors[] = [
                'message' => __('Input data is required.'),
                'code' => 'VALIDATION_ERROR',
                'field' => null
            ];
            return ['faq' => null, 'user_errors' => $errors];
        }

        try {
            $faq = $this->faqRepository->get((string)$args['id']);
        } catch (NoSuchEntityException $e) {
            return [
                'faq' => null,
                'user_errors' => [
                    [
                        'message' => __('FAQ with ID "%1" does not exist.', $args['id']),
                        'code' => 'NOT_FOUND',
                        'field' => 'id'
                    ]
                ],
            ];
        }

        $input = $args['input'];

        // Validate provided fields
        if (isset($input['title'])) {
            $title = trim($input['title']);
            if (empty($title)) {
                $errors[] = [
                    'message' => __('FAQ "title" cannot be empty or whitespace.'),
                    'code' => 'EMPTY_FIELD',
                    'field' => 'title'
                ];
            } elseif (mb_strlen($title) > 255) {
                $errors[] = [
                    'message' => __('FAQ "title" must not exceed 255 characters.'),
                    'code' => 'MAX_LENGTH_EXCEEDED',
                    'field' => 'title'
                ];
            } else {
                $faq->setTitle($title);
            }
        }

        if (isset($input['question'])) {
            $question = trim($input['question']);
            if (empty($question)) {
                $errors[] = [
                    'message' => __('FAQ "question" cannot be empty or whitespace.'),
                    'code' => 'EMPTY_FIELD',
                    'field' => 'question'
                ];
            } elseif (mb_strlen($question) > 1000) {
                $errors[] = [
                    'message' => __('FAQ "question" must not exceed 1000 characters.'),
                    'code' => 'MAX_LENGTH_EXCEEDED',
                    'field' => 'question'
                ];
            } else {
                $faq->setQuestion($question);
            }
        }

        if (isset($input['answer'])) {
            $answer = trim($input['answer']);
            if (empty($answer)) {
                $errors[] = [
                    'message' => __('FAQ "answer" cannot be empty or whitespace.'),
                    'code' => 'EMPTY_FIELD',
                    'field' => 'answer'
                ];
            } elseif (mb_strlen($answer) > 5000) {
                $errors[] = [
                    'message' => __('FAQ "answer" must not exceed 5000 characters.'),
                    'code' => 'MAX_LENGTH_EXCEEDED',
                    'field' => 'answer'
                ];
            } else {
                $faq->setAnswer($answer);
            }
        }

        if (isset($input['category'])) {
            $faq->setCategory(trim($input['category']));
        }

        if (isset($input['sort_order'])) {
            if ((int)$input['sort_order'] < 0) {
                $errors[] = [
                    'message' => __('FAQ "sort_order" must be a non-negative number.'),
                    'code' => 'INVALID_SORT_ORDER',
                    'field' => 'sort_order'
                ];
            } else {
                $faq->setSortOrder((string)$input['sort_order']);
            }
        }

        if (isset($input['is_active'])) {
            $faq->setIsActive($input['is_active'] ? '1' : '0');
        }

        // Return errors if validation failed
        if (!empty($errors)) {
            return ['faq' => null, 'user_errors' => $errors];
        }

        try {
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
                        'message' => __('Could not update FAQ: %1', $e->getMessage()),
                        'code' => 'SAVE_ERROR',
                        'field' => null
                    ]
                ],
            ];
        }
    }
}
