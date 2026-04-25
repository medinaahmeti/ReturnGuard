<?php

declare(strict_types=1);

namespace ReturnGuard\Core\Content\CustomerFlag;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @extends EntityCollection<CustomerFlagEntity>
 */
class CustomerFlagCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return CustomerFlagEntity::class;
    }
}