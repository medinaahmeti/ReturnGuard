<?php

declare(strict_types=1);

namespace ReturnGuard\Service;

use Psr\Log\LoggerInterface;
use ReturnGuard\Config\ReturnGuardConfigService;
use ReturnGuard\Service\Category\CategoryScoringRunner;
use ReturnGuard\Service\Product\ProductScoringRunner;
use ReturnGuard\Service\Customer\CustomerScoringRunner;
use ReturnGuard\Service\Shared\ReturnGuardSnapshotCleanupService;

class ReturnGuardScoringRunner
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly ReturnGuardConfigService $configService,
        private readonly ReturnGuardSnapshotCleanupService $cleanupService,
        private readonly CustomerScoringRunner $customerScoringRunner,
        private readonly ProductScoringRunner $productScoringRunner,
        private readonly CategoryScoringRunner $categoryScoringRunner
    ) {
    }

    public function run(): void
    {
        if (!$this->configService->isScoringEnabled()) {
            $this->logger->info('ReturnGuard scoring skipped because scoring is disabled.');

            return;
        }

        $this->logger->info('ReturnGuard scoring task started.');

        $deleted = $this->cleanupService->cleanupOldSnapshots(
            $this->configService->getSnapshotRetentionDays()
        );

        $this->logger->info('ReturnGuard snapshot cleanup finished.', [
            'deleted' => $deleted,
            'daysToKeep' => $this->configService->getSnapshotRetentionDays(),
        ]);

        $this->customerScoringRunner->run();
        $this->productScoringRunner->run();
        $this->categoryScoringRunner->run();

        $this->logger->info('ReturnGuard scoring task finished.');
    }
}