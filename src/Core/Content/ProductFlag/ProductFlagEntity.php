<?php

declare(strict_types=1);

namespace ReturnGuard\Core\Content\ProductFlag;

use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

class ProductFlagEntity extends Entity
{
    use EntityIdTrait;

    protected string $productId;

    protected string $productVersionId;

    protected string $flagType;

    protected bool $flagValue;

    protected float $score;

    protected ?string $reason = null;

    /**
     * @var array<string, mixed>|null
     */
    protected ?array $metadata = null;

    protected ?ProductEntity $product = null;

    public function getProductId(): string
    {
        return $this->productId;
    }

    public function setProductId(string $productId): void
    {
        $this->productId = $productId;
    }

    public function getProductVersionId(): string
    {
        return $this->productVersionId;
    }

    public function setProductVersionId(string $productVersionId): void
    {
        $this->productVersionId = $productVersionId;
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

    public function getProduct(): ?ProductEntity
    {
        return $this->product;
    }

    public function setProduct(?ProductEntity $product): void
    {
        $this->product = $product;
    }
}