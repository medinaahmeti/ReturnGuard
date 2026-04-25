<?php

declare(strict_types=1);

namespace ReturnGuard\Service\Category;

use ReturnGuard\Core\Content\CategoryFlag\CategoryFlagEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;

class CategoryFlagReader
{
    public function __construct(
        private readonly EntityRepository $categoryFlagRepository
    ) {
    }

    public function findFlagId(
        string $categoryId,
        string $categoryVersionId,
        string $flagType,
        ?Context $context = null
    ): ?string {
        $context ??= Context::createDefaultContext();

        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('categoryId', $categoryId));
        $criteria->addFilter(new EqualsFilter('categoryVersionId', $categoryVersionId));
        $criteria->addFilter(new EqualsFilter('flagType', $flagType));
        $criteria->setLimit(1);

        $id = $this->categoryFlagRepository->searchIds($criteria, $context)->firstId();

        return is_string($id) ? $id : null;
    }

    public function findOne(
        string $categoryId,
        string $categoryVersionId,
        string $flagType,
        ?Context $context = null
    ): ?CategoryFlagEntity {
        $context ??= Context::createDefaultContext();

        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('categoryId', $categoryId));
        $criteria->addFilter(new EqualsFilter('categoryVersionId', $categoryVersionId));
        $criteria->addFilter(new EqualsFilter('flagType', $flagType));
        $criteria->setLimit(1);

        $entity = $this->categoryFlagRepository->search($criteria, $context)->first();

        return $entity instanceof CategoryFlagEntity ? $entity : null;
    }
}