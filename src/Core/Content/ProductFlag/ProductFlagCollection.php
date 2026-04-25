<?php

declare(strict_types=1);

namespace ReturnGuard\Core\Content\ProductFlag;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @extends EntityCollection<ProductFlagEntity>
 */
class ProductFlagCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return ProductFlagEntity::class;
    }
}