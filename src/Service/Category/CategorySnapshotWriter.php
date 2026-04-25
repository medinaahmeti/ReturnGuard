<?php

declare(strict_types=1);

namespace ReturnGuard\Service\Category;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\Uuid\Uuid;

class CategorySnapshotWriter
{
    public function __construct(
        private readonly EntityRepository $riskSnapshotRepository,
        private readonly EntityRepository $categoryFlagRepository,
        private readonly CategoryFlagReader $categoryFlagReader
    ) {
    }

    /**
     * @param array<string, mixed> $signals
     */
    public function writeSnapshot(
        string $categoryId,
        string $categoryVersionId,
        float $score,
        string $riskLevel,
        array $signals,
        ?Context $context = null
    ): void {
        $context ??= Context::createDefaultContext();

        $this->unsetPreviousLatestSnapshots($categoryId, $categoryVersionId, $context);

        $this->riskSnapshotRepository->create([
            [
                'id' => Uuid::randomHex(),
                'score' => $score,
                'riskLevel' => $riskLevel,
                'signals' => [
                    'categoryId' => $categoryId,
                    'categoryVersionId' => $categoryVersionId,
                    'signals' => $signals,
                ],
                'snapshotType' => 'category',
                'isLatest' => true,
            ],
        ], $context);
    }

    /**
     * @param array<string, mixed> $metadata
     */
    public function upsertFlag(
        string $categoryId,
        string $categoryVersionId,
        string $flagType,
        bool $flagValue,
        float $score,
        ?string $reason,
        array $metadata = [],
        ?Context $context = null
    ): void {
        $context ??= Context::createDefaultContext();

        $existingId = $this->categoryFlagReader->findFlagId(
            $categoryId,
            $categoryVersionId,
            $flagType,
            $context
        );

        $payload = [
            'id' => $existingId ?? Uuid::randomHex(),
            'categoryId' => $categoryId,
            'categoryVersionId' => $categoryVersionId,
            'flagType' => $flagType,
            'flagValue' => $flagValue,
            'score' => $score,
            'reason' => $reason,
            'metadata' => $metadata,
        ];

        $this->categoryFlagRepository->upsert([$payload], $context);
    }

    private function unsetPreviousLatestSnapshots(
        string $categoryId,
        string $categoryVersionId,
        Context $context
    ): void {
        $ids = $this->findLatestSnapshotIds($categoryId, $categoryVersionId, $context);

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
    private function findLatestSnapshotIds(
        string $categoryId,
        string $categoryVersionId,
        Context $context
    ): array {
        $criteria = new \Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria();
        $criteria->addFilter(new \Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter('snapshotType', 'category'));
        $criteria->addFilter(new \Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter('isLatest', true));
        $criteria->addFilter(new \Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter('signals.categoryId', $categoryId));
        $criteria->addFilter(new \Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter('signals.categoryVersionId', $categoryVersionId));

        return $this->riskSnapshotRepository->searchIds($criteria, $context)->getIds();
    }
}