<?php

declare(strict_types=1);

namespace ReturnGuard\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1777016599AddIsLatestToRiskSnapshot extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1777016599;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            <<<'SQL'
            ALTER TABLE `return_guard_risk_snapshot`
            ADD COLUMN IF NOT EXISTS `is_latest` TINYINT(1) NOT NULL DEFAULT 1 AFTER `snapshot_type`
            SQL
        );

        $connection->executeStatement(
            <<<'SQL'
            CREATE INDEX `idx.return_guard_risk_snapshot.is_latest`
            ON `return_guard_risk_snapshot` (`is_latest`)
            SQL
        );
    }

    public function updateDestructive(Connection $connection): void
    {
    }
}