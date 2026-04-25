<?php

declare(strict_types=1);

namespace ReturnGuard\Service;

use ReturnGuard\Config\ReturnGuardConfigService;

class RiskScoringService
{
    public function __construct(
        private readonly ReturnGuardConfigService $configService
    ) {
    }

    /**
     * @param array<string, mixed> $signals
     */
    public function calculateOrderRisk(array $signals): float
    {
        $score = 0.0;

        $score += ((float) ($signals['customer_return_rate'] ?? 0.0)) * $this->configService->getCustomerReturnRateWeight();
        $score += ((float) ($signals['customer_cancel_rate'] ?? 0.0)) * $this->configService->getCustomerCancelRateWeight();
        $score += ((float) ($signals['product_return_rate'] ?? 0.0)) * $this->configService->getProductReturnRateWeight();
        $score += ((float) ($signals['product_cancel_rate'] ?? 0.0)) * $this->configService->getProductCancelRateWeight();
        $score += ((float) ($signals['category_return_rate'] ?? 0.0)) * $this->configService->getCategoryReturnRateWeight();
        $score += ((float) ($signals['category_cancel_rate'] ?? 0.0)) * $this->configService->getCategoryCancelRateWeight();
        $score += ((bool) ($signals['high_discount_order'] ?? false)) ? $this->configService->getHighDiscountOrderWeight() : 0.0;
        $score += ((bool) ($signals['multiple_sizes_same_order'] ?? false)) ? $this->configService->getMultipleSizesSameOrderWeight() : 0.0;
        $score += ((bool) ($signals['new_customer'] ?? false)) ? $this->configService->getNewCustomerWeight() : 0.0;

        return max(0.0, min(100.0, round($score, 2)));
    }

    public function classify(float $score): string
    {
        if ($score >= $this->configService->getHighRiskThreshold()) {
            return 'high';
        }

        if ($score >= $this->configService->getMediumRiskThreshold()) {
            return 'medium';
        }

        return 'low';
    }
}