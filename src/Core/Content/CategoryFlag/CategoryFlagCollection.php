<?php

declare(strict_types=1);

namespace ReturnGuard\Core\Content\CategoryFlag;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @extends EntityCollection<CategoryFlagEntity>
 */
class CategoryFlagCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return CategoryFlagEntity::class;
    }
}