<?php

declare(strict_types=1);

namespace ReturnGuard\Core\Content\RiskSnapshot;

use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

class RiskSnapshotEntity extends Entity
{
    use EntityIdTrait;

    protected ?string $customerId = null;

    protected ?string $orderId = null;

    protected ?string $productId = null;

    protected ?string $productVersionId = null;

    protected float $score;

    protected string $riskLevel;

    protected string $snapshotType;

    protected bool $isLatest;

    /**
     * @var array<string, mixed>|null
     */
    protected ?array $signals = null;

    protected ?CustomerEntity $customer = null;

    protected ?OrderEntity $order = null;

    protected ?ProductEntity $product = null;

    public function getCustomerId(): ?string
    {
        return $this->customerId;
    }

    public function setCustomerId(?string $customerId): void
    {
        $this->customerId = $customerId;
    }

    public function getOrderId(): ?string
    {
        return $this->orderId;
    }

    public function setOrderId(?string $orderId): void
    {
        $this->orderId = $orderId;
    }

    public function getProductId(): ?string
    {
        return $this->productId;
    }

    public function setProductId(?string $productId): void
    {
        $this->productId = $productId;
    }

    public function getProductVersionId(): ?string
    {
        return $this->productVersionId;
    }

    public function setProductVersionId(?string $productVersionId): void
    {
        $this->productVersionId = $productVersionId;
    }

    public function getScore(): float
    {
        return $this->score;
    }

    public function setScore(float $score): void
    {
        $this->score = $score;
    }

    public function getRiskLevel(): string
    {
        return $this->riskLevel;
    }

    public function setRiskLevel(string $riskLevel): void
    {
        $this->riskLevel = $riskLevel;
    }

    public function getSnapshotType(): string
    {
        return $this->snapshotType;
    }

    public function setSnapshotType(string $snapshotType): void
    {
        $this->snapshotType = $snapshotType;
    }

    public function isLatest(): bool
    {
        return $this->isLatest;
    }

    public function getIsLatest(): bool
    {
        return $this->isLatest;
    }

    public function setIsLatest(bool $isLatest): void
    {
        $this->isLatest = $isLatest;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getSignals(): ?array
    {
        return $this->signals;
    }

    /**
     * @param array<string, mixed>|null $signals
     */
    public function setSignals(?array $signals): void
    {
        $this->signals = $signals;
    }

    public function getCustomer(): ?CustomerEntity
    {
        return $this->customer;
    }

    public function setCustomer(?CustomerEntity $customer): void
    {
        $this->customer = $customer;
    }

    public function getOrder(): ?OrderEntity
    {
        return $this->order;
    }

    public function setOrder(?OrderEntity $order): void
    {
        $this->order = $order;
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