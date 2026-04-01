<?php
declare(strict_types=1);

namespace Mage\PracticeGraphql\Model\Resolver;

use Mage\PracticeGraphql\Api\FaqRepositoryInterface;
use Magento\Framework\Api\FilterBuilder;
use Magento\Framework\Api\Search\FilterGroupBuilder;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SortOrderBuilder;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

class GetFaqList implements ResolverInterface
{
    private FaqRepositoryInterface $faqRepository;
    private SearchCriteriaBuilder $searchCriteriaBuilder;
    private SortOrderBuilder $sortOrderBuilder;
    private FilterBuilder $filterBuilder;
    private FilterGroupBuilder $filterGroupBuilder;

    public function __construct(
        FaqRepositoryInterface $faqRepository,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        SortOrderBuilder $sortOrderBuilder,
        FilterBuilder $filterBuilder,
        FilterGroupBuilder $filterGroupBuilder
    ) {
        $this->faqRepository = $faqRepository;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
        $this->sortOrderBuilder = $sortOrderBuilder;
        $this->filterBuilder = $filterBuilder;
        $this->filterGroupBuilder = $filterGroupBuilder;
    }

    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null
    ) {
        $pageSize = $args['pageSize'] ?? 10;
        $currentPage = $args['currentPage'] ?? 1;

        if ($pageSize < 1) {
            throw new GraphQlInputException(__('pageSize must be greater than 0.'));
        }
        if ($currentPage < 1) {
            throw new GraphQlInputException(__('currentPage must be greater than 0.'));
        }

        $this->applyFilters($args['filter'] ?? []);
        $this->applySorting($args['sort'] ?? []);

        // Apply pagination
        $this->searchCriteriaBuilder->setPageSize($pageSize);
        $this->searchCriteriaBuilder->setCurrentPage($currentPage);

        $searchCriteria = $this->searchCriteriaBuilder->create();
        $searchResults = $this->faqRepository->getList($searchCriteria);

        $items = [];
        foreach ($searchResults->getItems() as $faq) {
            $items[] = [
                'faq_id'     => (int)$faq->getFaqId(),
                'title'      => $faq->getTitle(),
                'question'   => $faq->getQuestion(),
                'answer'     => $faq->getAnswer(),
                'category'   => $faq->getCategory(),
                'sort_order' => (int)$faq->getSortOrder(),
                'is_active'  => (bool)$faq->getIsActive(),
            ];
        }

        $totalCount = $searchResults->getTotalCount();
        $totalPages = (int)ceil($totalCount / $pageSize);

        return [
            'items'       => $items,
            'total_count' => $totalCount,
            'page_info'   => [
                'page_size'    => $pageSize,
                'current_page' => $currentPage,
                'total_pages'  => $totalPages,
            ],
        ];
    }

    /**
     * Apply filters from FaqFilterInput
     *
     * Supports Magento core filter patterns:
     * - FilterEqualTypeInput: eq (exact match), in (match any in list)
     * - FilterMatchTypeInput: match (LIKE search)
     * - FilterRangeTypeInput: from/to (range filter)
     */
    private function applyFilters(array $filters): void
    {
        // Default: show only active FAQs if is_active filter not provided
        if (!isset($filters['is_active'])) {
            $this->searchCriteriaBuilder->addFilter('is_active', 1);
        }

        foreach ($filters as $fieldName => $condition) {
            if (!is_array($condition)) {
                continue;
            }

            // FilterEqualTypeInput: eq
            if (isset($condition['eq'])) {
                $this->searchCriteriaBuilder->addFilter($fieldName, $condition['eq']);
                continue;
            }

            // FilterEqualTypeInput: in
            if (isset($condition['in'])) {
                $this->searchCriteriaBuilder->addFilter($fieldName, $condition['in'], 'in');
                continue;
            }

            // FilterMatchTypeInput: match (LIKE search)
            if (isset($condition['match'])) {
                $this->searchCriteriaBuilder->addFilter(
                    $fieldName,
                    '%' . $condition['match'] . '%',
                    'like'
                );
                continue;
            }

            // FilterRangeTypeInput: from/to
            if (isset($condition['from'])) {
                $this->searchCriteriaBuilder->addFilter($fieldName, $condition['from'], 'gteq');
            }
            if (isset($condition['to'])) {
                $this->searchCriteriaBuilder->addFilter($fieldName, $condition['to'], 'lteq');
            }
        }
    }

    /**
     * Apply sorting from FaqSortInput
     *
     * Uses Magento core SortEnum (ASC/DESC)
     */
    private function applySorting(array $sort): void
    {
        if (empty($sort)) {
            // Default sort by sort_order ASC
            $sortOrder = $this->sortOrderBuilder
                ->setField('sort_order')
                ->setDirection('ASC')
                ->create();
            $this->searchCriteriaBuilder->addSortOrder($sortOrder);
            return;
        }

        foreach ($sort as $fieldName => $direction) {
            $sortOrder = $this->sortOrderBuilder
                ->setField($fieldName)
                ->setDirection($direction)
                ->create();
            $this->searchCriteriaBuilder->addSortOrder($sortOrder);
        }
    }
}
