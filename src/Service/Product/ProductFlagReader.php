<?php

declare(strict_types=1);

namespace ReturnGuard\Service\Product;

use ReturnGuard\Core\Content\ProductFlag\ProductFlagEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;

class ProductFlagReader
{
    public function __construct(
        private readonly EntityRepository $productFlagRepository
    ) {
    }

    public function findFlagId(
        string $productId,
        string $productVersionId,
        string $flagType,
        ?Context $context = null
    ): ?string {
        $context ??= Context::createDefaultContext();

        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('productId', $productId));
        $criteria->addFilter(new EqualsFilter('productVersionId', $productVersionId));
        $criteria->addFilter(new EqualsFilter('flagType', $flagType));
        $criteria->setLimit(1);

        $id = $this->productFlagRepository->searchIds($criteria, $context)->firstId();

        return is_string($id) ? $id : null;
    }

    public function findOne(
        string $productId,
        string $productVersionId,
        string $flagType,
        ?Context $context = null
    ): ?ProductFlagEntity {
        $context ??= Context::createDefaultContext();

        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('productId', $productId));
        $criteria->addFilter(new EqualsFilter('productVersionId', $productVersionId));
        $criteria->addFilter(new EqualsFilter('flagType', $flagType));
        $criteria->setLimit(1);

        $entity = $this->productFlagRepository->search($criteria, $context)->first();

        return $entity instanceof ProductFlagEntity ? $entity : null;
    }
}