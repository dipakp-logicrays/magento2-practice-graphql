<?php
declare(strict_types=1);

namespace Mage\PracticeGraphql\Model\Resolver;

use Mage\PracticeGraphql\Api\FaqRepositoryInterface;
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

    public function __construct(
        FaqRepositoryInterface $faqRepository,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        SortOrderBuilder $sortOrderBuilder
    ) {
        $this->faqRepository = $faqRepository;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
        $this->sortOrderBuilder = $sortOrderBuilder;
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

        // Apply is_active filter
        // Default: show only active FAQs
        // If user explicitly passes is_active: false, show inactive FAQs
        // If user explicitly passes is_active: true, show active FAQs
        if (isset($args['is_active'])) {
            $this->searchCriteriaBuilder->addFilter('is_active', $args['is_active'] ? 1 : 0);
        } else {
            $this->searchCriteriaBuilder->addFilter('is_active', 1);
        }

        // Apply category filter
        if (isset($args['category'])) {
            $this->searchCriteriaBuilder->addFilter('category', $args['category']);
        }

        // Apply search/keyword filter (searches in title, question, and answer)
        if (isset($args['search']) && trim($args['search']) !== '') {
            $searchTerm = trim($args['search']);
            $this->searchCriteriaBuilder->addFilter('title', '%' . $searchTerm . '%', 'like');
        }

        // Apply sorting
        $sortField = $args['sortField'] ?? 'sort_order';
        $sortDirection = $args['sortOrder'] ?? 'ASC';
        $sortOrder = $this->sortOrderBuilder
            ->setField($sortField)
            ->setDirection($sortDirection)
            ->create();
        $this->searchCriteriaBuilder->addSortOrder($sortOrder);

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
}
