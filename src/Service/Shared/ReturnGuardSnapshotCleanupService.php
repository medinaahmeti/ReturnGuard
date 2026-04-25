<?php

declare(strict_types=1);

namespace ReturnGuard\Service\Shared;

use DateInterval;
use DateTimeImmutable;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\RangeFilter;

class ReturnGuardSnapshotCleanupService
{
    private const DELETE_BATCH_SIZE = 250;

    public function __construct(
        private readonly EntityRepository $riskSnapshotRepository
    ) {
    }

    public function cleanupOldSnapshots(int $daysToKeep, ?Context $context = null): int
    {
        $context ??= Context::createDefaultContext();

        if ($daysToKeep < 0) {
            $daysToKeep = 0;
        }

        $cutoff = (new DateTimeImmutable())
            ->sub(new DateInterval(sprintf('P%dD', $daysToKeep)))
            ->format(DATE_ATOM);

        $deleted = 0;

        do {
            $criteria = new Criteria();
            $criteria->setLimit(self::DELETE_BATCH_SIZE);
            $criteria->addFilter(new RangeFilter('createdAt', [
                RangeFilter::LT => $cutoff,
            ]));

            $idsResult = $this->riskSnapshotRepository->searchIds($criteria, $context);
            $ids = $idsResult->getIds();

            if ($ids === []) {
                break;
            }

            $payload = array_map(
                static fn(string $id): array => ['id' => $id],
                $ids
            );

            $this->riskSnapshotRepository->delete($payload, $context);

            $deleted += count($ids);
        } while (count($ids) === self::DELETE_BATCH_SIZE);

        return $deleted;
    }
}