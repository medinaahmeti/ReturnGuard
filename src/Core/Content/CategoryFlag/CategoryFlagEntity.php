<?php

declare(strict_types=1);

namespace ReturnGuard\Core\Content\CategoryFlag;

use Shopware\Core\Content\Category\CategoryEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

class CategoryFlagEntity extends Entity
{
    use EntityIdTrait;

    protected string $categoryId;

    protected string $categoryVersionId;

    protected string $flagType;

    protected bool $flagValue;

    protected float $score;

    protected ?string $reason = null;

    /**
     * @var array<string, mixed>|null
     */
    protected ?array $metadata = null;

    protected ?CategoryEntity $category = null;

    public function getCategoryId(): string
    {
        return $this->categoryId;
    }

    public function setCategoryId(string $categoryId): void
    {
        $this->categoryId = $categoryId;
    }

    public function getCategoryVersionId(): string
    {
        return $this->categoryVersionId;
    }

    public function setCategoryVersionId(string $categoryVersionId): void
    {
        $this->categoryVersionId = $categoryVersionId;
    }

    public function getFlagType(): string
    {
        return $this->flagType;
    }

    public function setFlagType(string $flagType): void
    {
        $this->flagType = $flagType;
    }

    public function isFlagValue(): bool
    {
        return $this->flagValue;
    }

    public function getFlagValue(): bool
    {
        return $this->flagValue;
    }

    public function setFlagValue(bool $flagValue): void
    {
        $this->flagValue = $flagValue;
    }

    public function getScore(): float
    {
        return $this->score;
    }

    public function setScore(float $score): void
    {
        $this->score = $score;
    }

    public function getReason(): ?string
    {
        return $this->reason;
    }

    public function setReason(?string $reason): void
    {
        $this->reason = $reason;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getMetadata(): ?array
    {
        return $this->metadata;
    }

    /**
     * @param array<string, mixed>|null $metadata
     */
    public function setMetadata(?array $metadata): void
    {
        $this->metadata = $metadata;
    }

    public function getCategory(): ?CategoryEntity
    {
        return $this->category;
    }

    public function setCategory(?CategoryEntity $category): void
    {
        $this->category = $category;
    }
}