<?php

declare(strict_types=1);

namespace ReturnGuard\Service\Customer;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\Uuid\Uuid;

class CustomerSnapshotWriter
{
    public function __construct(
        private readonly EntityRepository $riskSnapshotRepository,
        private readonly EntityRepository $customerFlagRepository,
        private readonly CustomerFlagReader $customerFlagReader
    ) {
    }

    /**
     * @param array<string, mixed> $signals
     */
    public function writeSnapshot(
        string $customerId,
        float $score,
        string $riskLevel,
        array $signals,
        ?Context $context = null
    ): void {
        $context ??= Context::createDefaultContext();

        $this->unsetPreviousLatestSnapshots($customerId, $context);

        $this->riskSnapshotRepository->create([
            [
                'id' => Uuid::randomHex(),
                'customerId' => $customerId,
                'score' => $score,
                'riskLevel' => $riskLevel,
                'signals' => $signals,
                'snapshotType' => 'customer',
                'isLatest' => true,
            ],
        ], $context);
    }

    /**
     * @param array<string, mixed> $metadata
     */
    public function upsertFlag(
        string $customerId,
        string $flagType,
        bool $flagValue,
        float $score,
        ?string $reason,
        array $metadata = [],
        ?Context $context = null
    ): void {
        $context ??= Context::createDefaultContext();

        $existingId = $this->customerFlagReader->findFlagId($customerId, $flagType, $context);

        $payload = [
            'id' => $existingId ?? Uuid::randomHex(),
            'customerId' => $customerId,
            'flagType' => $flagType,
            'flagValue' => $flagValue,
            'score' => $score,
            'reason' => $reason,
            'metadata' => $metadata,
        ];

        $this->customerFlagRepository->upsert([$payload], $context);
    }

    private function unsetPreviousLatestSnapshots(string $customerId, Context $context): void
    {
        $ids = $this->findLatestSnapshotIds($customerId, $context);

        if ($ids === []) {
            return;
        }

        $payload = array_map(
            static fn(string $id): array => [
                'id' => $id,
                'isLatest' => false,
            ],
            $ids
        );

        $this->riskSnapshotRepository->upsert($payload, $context);
    }

    /**
     * @return array<int, string>
     */
    private function findLatestSnapshotIds(string $customerId, Context $context): array
    {
        $criteria = new \Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria();
        $criteria->addFilter(new \Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter('customerId', $customerId));
        $criteria->addFilter(new \Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter('snapshotType', 'customer'));
        $criteria->addFilter(new \Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter('isLatest', true));

        return $this->riskSnapshotRepository->searchIds($criteria, $context)->getIds();
    }
}