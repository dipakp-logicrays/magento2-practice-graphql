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
            throw new GraphQlInputException(__('FAQ "id" must be a positive number.'));
        }

        try {
            $this->faqRepository->deleteById((string)$args['id']);

            return [
                'success' => true,
                'message' => __('FAQ with ID "%1" deleted successfully.', $args['id']),
            ];
        } catch (NoSuchEntityException $e) {
            throw new GraphQlNoSuchEntityException(
                __('FAQ with ID "%1" does not exist.', $args['id']),
                $e
            );
        } catch (LocalizedException $e) {
            throw new GraphQlInputException(__('Could not delete FAQ: %1', $e->getMessage()));
        }
    }
}
