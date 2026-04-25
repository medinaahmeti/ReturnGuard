<?php

declare(strict_types=1);

namespace ReturnGuard\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1776933241CreateCategoryFlagTable extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1776933241;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            <<<'SQL'
            CREATE TABLE IF NOT EXISTS `return_guard_category_flag` (
                `id` BINARY(16) NOT NULL,
                `category_id` BINARY(16) NOT NULL,
                `category_version_id` BINARY(16) NOT NULL,
                `flag_type` VARCHAR(64) NOT NULL,
                `flag_value` TINYINT(1) NOT NULL DEFAULT 1,
                `score` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `reason` VARCHAR(255) NULL,
                `metadata` JSON NULL,
                `created_at` DATETIME(3) NOT NULL,
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`),
                CONSTRAINT `uniq.return_guard_category_flag.category_flag_type`
                    UNIQUE (`category_id`, `category_version_id`, `flag_type`),
                CONSTRAINT `fk.return_guard_category_flag.category`
                    FOREIGN KEY (`category_id`, `category_version_id`)
                    REFERENCES `category` (`id`, `version_id`)
                    ON DELETE CASCADE
                    ON UPDATE CASCADE,
                INDEX `idx.return_guard_category_flag.category` (`category_id`, `category_version_id`),
                INDEX `idx.return_guard_category_flag.flag_type` (`flag_type`),
                INDEX `idx.return_guard_category_flag.flag_value` (`flag_value`),
                INDEX `idx.return_guard_category_flag.score` (`score`),
                INDEX `idx.return_guard_category_flag.created_at` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            SQL
        );
    }

    public function updateDestructive(Connection $connection): void
    {
    }
}