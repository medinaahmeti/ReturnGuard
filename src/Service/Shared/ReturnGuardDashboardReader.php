<?php

declare(strict_types=1);

namespace ReturnGuard\Service\Shared;

use ReturnGuard\Core\Content\CategoryFlag\CategoryFlagCollection;
use ReturnGuard\Core\Content\CategoryFlag\CategoryFlagEntity;
use ReturnGuard\Core\Content\CustomerFlag\CustomerFlagCollection;
use ReturnGuard\Core\Content\CustomerFlag\CustomerFlagEntity;
use ReturnGuard\Core\Content\ProductFlag\ProductFlagCollection;
use ReturnGuard\Core\Content\ProductFlag\ProductFlagEntity;
use ReturnGuard\Core\Content\RiskSnapshot\RiskSnapshotCollection;
use ReturnGuard\Core\Content\RiskSnapshot\RiskSnapshotEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;

class ReturnGuardDashboardReader
{
    public function __construct(
        private readonly EntityRepository $riskSnapshotRepository,
        private readonly EntityRepository $customerFlagRepository,
        private readonly EntityRepository $productFlagRepository,
        private readonly EntityRepository $categoryFlagRepository
    ) {
    }

    /**
     * @return CustomerFlagCollection<CustomerFlagEntity>
     */
    public function getTopCustomerFlags(int $limit = 25, ?Context $context = null): CustomerFlagCollection
    {
        $context ??= Context::createDefaultContext();

        $criteria = new Criteria();
        $criteria->setLimit($limit);
        $criteria->addAssociation('customer');
        $criteria->addSorting(new FieldSorting('score', FieldSorting::DESCENDING));
        $criteria->addSorting(new FieldSorting('createdAt', FieldSorting::DESCENDING));

        /** @var CustomerFlagCollection<CustomerFlagEntity> $result */
        $result = $this->customerFlagRepository->search($criteria, $context)->getEntities();

        return $result;
    }

    /**
     * @return ProductFlagCollection<ProductFlagEntity>
     */
    public function getTopProductFlags(int $limit = 25, ?Context $context = null): ProductFlagCollection
    {
        $context ??= Context::createDefaultContext();

        $criteria = new Criteria();
        $criteria->setLimit($limit);
        $criteria->addAssociation('product');
        $criteria->addSorting(new FieldSorting('score', FieldSorting::DESCENDING));
        $criteria->addSorting(new FieldSorting('createdAt', FieldSorting::DESCENDING));

        /** @var ProductFlagCollection<ProductFlagEntity> $result */
        $result = $this->productFlagRepository->search($criteria, $context)->getEntities();

        return $result;
    }

    /**
     * @return CategoryFlagCollection<CategoryFlagEntity>
     */
    public function getTopCategoryFlags(int $limit = 25, ?Context $context = null): CategoryFlagCollection
    {
        $context ??= Context::createDefaultContext();

        $criteria = new Criteria();
        $criteria->setLimit($limit);
        $criteria->addAssociation('category');
        $criteria->addSorting(new FieldSorting('score', FieldSorting::DESCENDING));
        $criteria->addSorting(new FieldSorting('createdAt', FieldSorting::DESCENDING));

        /** @var CategoryFlagCollection<CategoryFlagEntity> $result */
        $result = $this->categoryFlagRepository->search($criteria, $context)->getEntities();

        return $result;
    }

    /**
     * @return RiskSnapshotCollection<RiskSnapshotEntity>
     */
    public function getLatestSnapshots(int $limit = 50, ?Context $context = null): RiskSnapshotCollection
    {
        $context ??= Context::createDefaultContext();

        $criteria = new Criteria();
        $criteria->setLimit($limit);
        $criteria->addAssociation('customer');
        $criteria->addAssociation('order');
        $criteria->addAssociation('product');
        $criteria->addFilter(new EqualsFilter('isLatest', true));
        $criteria->addSorting(new FieldSorting('createdAt', FieldSorting::DESCENDING));

        /** @var RiskSnapshotCollection<RiskSnapshotEntity> $result */
        $result = $this->riskSnapshotRepository->search($criteria, $context)->getEntities();

        return $result;
    }
}