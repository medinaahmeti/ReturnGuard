<?php

declare(strict_types=1);

namespace ReturnGuard\Service\Customer;

use ReturnGuard\Core\Content\CustomerFlag\CustomerFlagEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;

class CustomerFlagReader
{
    public function __construct(
        private readonly EntityRepository $customerFlagRepository
    ) {
    }

    public function findFlagId(
        string $customerId,
        string $flagType,
        ?Context $context = null
    ): ?string {
        $context ??= Context::createDefaultContext();

        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('customerId', $customerId));
        $criteria->addFilter(new EqualsFilter('flagType', $flagType));
        $criteria->setLimit(1);

        $id = $this->customerFlagRepository->searchIds($criteria, $context)->firstId();

        return is_string($id) ? $id : null;
    }

    public function findOne(
        string $customerId,
        string $flagType,
        ?Context $context = null
    ): ?CustomerFlagEntity {
        $context ??= Context::createDefaultContext();

        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('customerId', $customerId));
        $criteria->addFilter(new EqualsFilter('flagType', $flagType));
        $criteria->setLimit(1);

        $entity = $this->customerFlagRepository->search($criteria, $context)->first();

        return $entity instanceof CustomerFlagEntity ? $entity : null;
    }
}