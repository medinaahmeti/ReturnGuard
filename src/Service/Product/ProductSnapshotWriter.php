<?php

declare(strict_types=1);

namespace ReturnGuard\Service\Product;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\Uuid\Uuid;

class ProductSnapshotWriter
{
    public function __construct(
        private readonly EntityRepository $riskSnapshotRepository,
        private readonly EntityRepository $productFlagRepository,
        private readonly ProductFlagReader $productFlagReader
    ) {
    }

    /**
     * @param array<string, mixed> $signals
     */
    public function writeSnapshot(
        string $productId,
        string $productVersionId,
        float $score,
        string $riskLevel,
        array $signals,
        ?Context $context = null
    ): void {
        $context ??= Context::createDefaultContext();

        $this->unsetPreviousLatestSnapshots($productId, $productVersionId, $context);

        $this->riskSnapshotRepository->create([
            [
                'id' => Uuid::randomHex(),
                'productId' => $productId,
                'productVersionId' => $productVersionId,
                'score' => $score,
                'riskLevel' => $riskLevel,
                'signals' => $signals,
                'snapshotType' => 'product',
                'isLatest' => true,
            ],
        ], $context);
    }

    /**
     * @param array<string, mixed> $metadata
     */
    public function upsertFlag(
        string $productId,
        string $productVersionId,
        string $flagType,
        bool $flagValue,
        float $score,
        ?string $reason,
        array $metadata = [],
        ?Context $context = null
    ): void {
        $context ??= Context::createDefaultContext();

        $existingId = $this->productFlagReader->findFlagId(
            $productId,
            $productVersionId,
            $flagType,
            $context
        );

        $payload = [
            'id' => $existingId ?? Uuid::randomHex(),
            'productId' => $productId,
            'productVersionId' => $productVersionId,
            'flagType' => $flagType,
            'flagValue' => $flagValue,
            'score' => $score,
            'reason' => $reason,
            'metadata' => $metadata,
        ];

        $this->productFlagRepository->upsert([$payload], $context);
    }

    private function unsetPreviousLatestSnapshots(
        string $productId,
        string $productVersionId,
        Context $context
    ): void {
        $ids = $this->findLatestSnapshotIds($productId, $productVersionId, $context);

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
        string $productId,
        string $productVersionId,
        Context $context
    ): array {
        $criteria = new \Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria();
        $criteria->addFilter(new \Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter('productId', $productId));
        $criteria->addFilter(new \Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter('productVersionId', $productVersionId));
        $criteria->addFilter(new \Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter('snapshotType', 'product'));
        $criteria->addFilter(new \Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter('isLatest', true));

        return $this->riskSnapshotRepository->searchIds($criteria, $context)->getIds();
    }
}