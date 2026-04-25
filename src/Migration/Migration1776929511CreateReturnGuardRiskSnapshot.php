<?php

declare(strict_types=1);

namespace ReturnGuard\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1776929511CreateReturnGuardRiskSnapshot extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1776929511;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            <<<'SQL'
            CREATE TABLE IF NOT EXISTS `return_guard_risk_snapshot` (
                `id` BINARY(16) NOT NULL,
                `customer_id` BINARY(16) NULL,
                `order_id` BINARY(16) NULL,
                `product_id` BINARY(16) NULL,
                `product_version_id` BINARY(16) NULL,
                `score` DECIMAL(10,2) NOT NULL,
                `risk_level` VARCHAR(32) NOT NULL,
                `signals` JSON NULL,
                `snapshot_type` VARCHAR(32) NOT NULL,
                `created_at` DATETIME(3) NOT NULL,
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`),
                CONSTRAINT `fk__return_guard_risk_snapshot__customer_id`
                    FOREIGN KEY (`customer_id`)
                    REFERENCES `customer` (`id`)
                    ON DELETE SET NULL
                    ON UPDATE CASCADE,
                CONSTRAINT `fk__return_guard_risk_snapshot__order_id`
                    FOREIGN KEY (`order_id`)
                    REFERENCES `order` (`id`)
                    ON DELETE SET NULL
                    ON UPDATE CASCADE,
                CONSTRAINT `fk__return_guard_risk_snapshot__product`
                    FOREIGN KEY (`product_id`, `product_version_id`)
                    REFERENCES `product` (`id`, `version_id`)
                    ON DELETE SET NULL
                    ON UPDATE CASCADE,
                INDEX `idx.return_guard_risk_snapshot.customer_id` (`customer_id`),
                INDEX `idx.return_guard_risk_snapshot.order_id` (`order_id`),
                INDEX `idx.return_guard_risk_snapshot.product_id` (`product_id`, `product_version_id`),
                INDEX `idx.return_guard_risk_snapshot.risk_level` (`risk_level`),
                INDEX `idx.return_guard_risk_snapshot.snapshot_type` (`snapshot_type`),
                INDEX `idx.return_guard_risk_snapshot.created_at` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            SQL
        );
    }

    public function updateDestructive(Connection $connection): void
    {
    }
}