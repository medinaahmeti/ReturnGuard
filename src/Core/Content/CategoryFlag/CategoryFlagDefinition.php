<?php

declare(strict_types=1);

namespace ReturnGuard\Core\Content\CategoryFlag;

use Shopware\Core\Content\Category\CategoryDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\BoolField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\CreatedAtField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FloatField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\JsonField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ReferenceVersionField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\UpdatedAtField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ApiAware;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;

class CategoryFlagDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'return_guard_category_flag';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return CategoryFlagEntity::class;
    }

    public function getCollectionClass(): string
    {
        return CategoryFlagCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new Required(), new PrimaryKey(), new ApiAware()),

            (new FkField('category_id', 'categoryId', CategoryDefinition::class))->addFlags(new Required(), new ApiAware()),
            (new ReferenceVersionField(CategoryDefinition::class, 'category_version_id'))->addFlags(new Required(), new ApiAware()),

            (new StringField('flag_type', 'flagType'))->addFlags(new Required(), new ApiAware()),
            (new BoolField('flag_value', 'flagValue'))->addFlags(new Required(), new ApiAware()),
            (new FloatField('score', 'score'))->addFlags(new Required(), new ApiAware()),
            (new StringField('reason', 'reason'))->addFlags(new ApiAware()),
            (new JsonField('metadata', 'metadata'))->addFlags(new ApiAware()),

            (new ManyToOneAssociationField('category', 'category_id', CategoryDefinition::class, 'id', false))->addFlags(new ApiAware()),

            (new CreatedAtField())->addFlags(new Required(), new ApiAware()),
            (new UpdatedAtField())->addFlags(new ApiAware()),
        ]);
    }
}