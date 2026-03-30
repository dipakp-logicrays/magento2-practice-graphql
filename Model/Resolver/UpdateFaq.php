<?php
declare(strict_types=1);

namespace Mage\PracticeGraphql\Model\Resolver;

use Mage\PracticeGraphql\Api\FaqRepositoryInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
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

        // Validate ID is a positive number
        if ((int)$args['id'] <= 0) {
            throw new GraphQlInputException(__('FAQ "id" must be a positive number.'));
        }

        if (!isset($args['input']) || empty($args['input'])) {
            throw new GraphQlInputException(__('Input data is required.'));
        }

        try {
            $faq = $this->faqRepository->get((string)$args['id']);
        } catch (NoSuchEntityException $e) {
            throw new GraphQlNoSuchEntityException(
                __('FAQ with ID "%1" does not exist.', $args['id']),
                $e
            );
        }

        $input = $args['input'];

        // Update only provided fields with validation
        if (isset($input['title'])) {
            $title = trim($input['title']);
            if (empty($title)) {
                throw new GraphQlInputException(__('FAQ "title" cannot be empty or whitespace.'));
            }
            if (mb_strlen($title) > 255) {
                throw new GraphQlInputException(__('FAQ "title" must not exceed 255 characters.'));
            }
            $faq->setTitle($title);
        }

        if (isset($input['question'])) {
            $question = trim($input['question']);
            if (empty($question)) {
                throw new GraphQlInputException(__('FAQ "question" cannot be empty or whitespace.'));
            }
            if (mb_strlen($question) > 1000) {
                throw new GraphQlInputException(__('FAQ "question" must not exceed 1000 characters.'));
            }
            $faq->setQuestion($question);
        }

        if (isset($input['answer'])) {
            $answer = trim($input['answer']);
            if (empty($answer)) {
                throw new GraphQlInputException(__('FAQ "answer" cannot be empty or whitespace.'));
            }
            if (mb_strlen($answer) > 5000) {
                throw new GraphQlInputException(__('FAQ "answer" must not exceed 5000 characters.'));
            }
            $faq->setAnswer($answer);
        }

        if (isset($input['category'])) {
            $faq->setCategory(trim($input['category']));
        }

        if (isset($input['sort_order'])) {
            if ((int)$input['sort_order'] < 0) {
                throw new GraphQlInputException(__('FAQ "sort_order" must be a non-negative number.'));
            }
            $faq->setSortOrder((string)$input['sort_order']);
        }

        if (isset($input['is_active'])) {
            $faq->setIsActive($input['is_active'] ? '1' : '0');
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
                'message' => 'FAQ updated successfully.',
            ];
        } catch (LocalizedException $e) {
            throw new GraphQlInputException(__('Could not update FAQ: %1', $e->getMessage()));
        }
    }
}
