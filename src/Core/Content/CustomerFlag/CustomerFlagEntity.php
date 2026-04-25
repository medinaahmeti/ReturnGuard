<?php

declare(strict_types=1);

namespace ReturnGuard\Core\Content\CustomerFlag;

use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

class CustomerFlagEntity extends Entity
{
    use EntityIdTrait;

    protected string $customerId;

    protected string $flagType;

    protected bool $flagValue;

    protected float $score;

    protected ?string $reason = null;

    /**
     * @var array<string, mixed>|null
     */
    protected ?array $metadata = null;

    protected ?CustomerEntity $customer = null;

    public function getCustomerId(): string
    {
        return $this->customerId;
    }

    public function setCustomerId(string $customerId): void
    {
        $this->customerId = $customerId;
    }

    public function getFlagType(): string
    {
        return $this->flagType;
    }

    public function setFlagType(string $flagType): void
    {
        $this->flagType = $flagType;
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

    public function getCustomer(): ?CustomerEntity
    {
        return $this->customer;
    }

    public function setCustomer(?CustomerEntity $customer): void
    {
        $this->customer = $customer;
    }
}