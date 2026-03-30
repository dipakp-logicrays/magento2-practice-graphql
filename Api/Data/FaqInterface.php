<?php
/**
 * Copyright © 2026 All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Mage\PracticeGraphql\Api\Data;

interface FaqInterface
{

    const ANSWER = 'answer';
    const QUESTION = 'question';
    const TITLE = 'title';
    const FAQ_ID = 'faq_id';
    const IS_ACTIVE = 'is_active';
    const SORT_ORDER = 'sort_order';
    const CATEGORY = 'category';

    /**
     * Get faq_id
     * @return string|null
     */
    public function getFaqId();

    /**
     * Set faq_id
     * @param string $faqId
     * @return \Mage\PracticeGraphql\Faq\Api\Data\FaqInterface
     */
    public function setFaqId($faqId);

    /**
     * Get title
     * @return string|null
     */
    public function getTitle();

    /**
     * Set title
     * @param string $title
     * @return \Mage\PracticeGraphql\Faq\Api\Data\FaqInterface
     */
    public function setTitle($title);

    /**
     * Get question
     * @return string|null
     */
    public function getQuestion();

    /**
     * Set question
     * @param string $question
     * @return \Mage\PracticeGraphql\Faq\Api\Data\FaqInterface
     */
    public function setQuestion($question);

    /**
     * Get answer
     * @return string|null
     */
    public function getAnswer();

    /**
     * Set answer
     * @param string $answer
     * @return \Mage\PracticeGraphql\Faq\Api\Data\FaqInterface
     */
    public function setAnswer($answer);

    /**
     * Get category
     * @return string|null
     */
    public function getCategory();

    /**
     * Set category
     * @param string $category
     * @return \Mage\PracticeGraphql\Faq\Api\Data\FaqInterface
     */
    public function setCategory($category);

    /**
     * Get sort_order
     * @return string|null
     */
    public function getSortOrder();

    /**
     * Set sort_order
     * @param string $sortOrder
     * @return \Mage\PracticeGraphql\Faq\Api\Data\FaqInterface
     */
    public function setSortOrder($sortOrder);

    /**
     * Get is_active
     * @return string|null
     */
    public function getIsActive();

    /**
     * Set is_active
     * @param string $isActive
     * @return \Mage\PracticeGraphql\Faq\Api\Data\FaqInterface
     */
    public function setIsActive($isActive);
}

