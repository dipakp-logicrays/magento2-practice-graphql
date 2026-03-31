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

class DeleteFaq implements ResolverInterface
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
            return [
                'success' => false,
                'user_errors' => [
                    [
                        'message' => __('FAQ "id" must be a positive number.'),
                        'code' => 'INVALID_ID',
                        'field' => 'id'
                    ]
                ],
            ];
        }

        try {
            $this->faqRepository->deleteById((string)$args['id']);

            return [
                'success' => true,
                'user_errors' => [],
            ];
        } catch (NoSuchEntityException $e) {
            return [
                'success' => false,
                'user_errors' => [
                    [
                        'message' => __('FAQ with ID "%1" does not exist.', $args['id']),
                        'code' => 'NOT_FOUND',
                        'field' => 'id'
                    ]
                ],
            ];
        } catch (LocalizedException $e) {
            return [
                'success' => false,
                'user_errors' => [
                    [
                        'message' => __('Could not delete FAQ: %1', $e->getMessage()),
                        'code' => 'DELETE_ERROR',
                        'field' => null
                    ]
                ],
            ];
        }
    }
}
