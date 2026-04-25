<?php

declare(strict_types=1);

namespace ReturnGuard\Core\Content\RiskSnapshot;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @extends EntityCollection<RiskSnapshotEntity>
 */
class RiskSnapshotCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return RiskSnapshotEntity::class;
    }
}