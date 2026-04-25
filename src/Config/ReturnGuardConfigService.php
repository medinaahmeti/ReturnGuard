<?php

declare(strict_types=1);

namespace ReturnGuard\Config;

use Shopware\Core\System\SystemConfig\SystemConfigService;

class ReturnGuardConfigService
{
    private const CONFIG_PREFIX = 'ReturnGuard.config.';

    public function __construct(
        private readonly SystemConfigService $systemConfigService
    ) {
    }

    public function isScoringEnabled(): bool
    {
        return (bool) $this->get('enableScoring', true);
    }

    public function getHighRiskThreshold(): float
    {
        return (float) $this->get('highRiskThreshold', 70);
    }

    public function getMediumRiskThreshold(): float
    {
        return (float) $this->get('mediumRiskThreshold', 40);
    }

    public function getMinimumOrdersForPatternAnalysis(): int
    {
        return (int) $this->get('minimumOrdersForPatternAnalysis', 3);
    }

    public function getDashboardTopLimit(): int
    {
        $value = (int) $this->get('dashboardTopLimit', 25);

        return $value > 0 ? $value : 25;
    }

    public function getCustomerReturnRateFlagThreshold(): float
    {
        return (float) $this->get('customerReturnRateFlagThreshold', 0.30);
    }

    public function getCustomerCancelRateFlagThreshold(): float
    {
        return (float) $this->get('customerCancelRateFlagThreshold', 0.20);
    }

    public function getProductReturnRateFlagThreshold(): float
    {
        return (float) $this->get('productReturnRateFlagThreshold', 0.30);
    }

    public function getProductCancelRateFlagThreshold(): float
    {
        return (float) $this->get('productCancelRateFlagThreshold', 0.20);
    }

    public function getCategoryReturnRateFlagThreshold(): float
    {
        return (float) $this->get('categoryReturnRateFlagThreshold', 0.30);
    }

    public function getCategoryCancelRateFlagThreshold(): float
    {
        return (float) $this->get('categoryCancelRateFlagThreshold', 0.20);
    }

    public function getMultipleSizesFrequencyThreshold(): float
    {
        return (float) $this->get('multipleSizesFrequencyThreshold', 0.30);
    }

    public function getNewCustomerOrderThreshold(): int
    {
        return (int) $this->get('newCustomerOrderThreshold', 3);
    }

    public function getSnapshotRetentionDays(): int
    {
        return (int) $this->get('snapshotRetentionDays', 30);
    }

    public function getCustomerReturnRateWeight(): float
    {
        return (float) $this->get('customerReturnRateWeight', 35.0);
    }

    public function getCustomerCancelRateWeight(): float
    {
        return (float) $this->get('customerCancelRateWeight', 20.0);
    }

    public function getProductReturnRateWeight(): float
    {
        return (float) $this->get('productReturnRateWeight', 20.0);
    }

    public function getProductCancelRateWeight(): float
    {
        return (float) $this->get('productCancelRateWeight', 12.0);
    }

    public function getCategoryReturnRateWeight(): float
    {
        return (float) $this->get('categoryReturnRateWeight', 10.0);
    }

    public function getCategoryCancelRateWeight(): float
    {
        return (float) $this->get('categoryCancelRateWeight', 8.0);
    }

    public function getHighDiscountOrderWeight(): float
    {
        return (float) $this->get('highDiscountOrderWeight', 5.0);
    }

    public function getMultipleSizesSameOrderWeight(): float
    {
        return (float) $this->get('multipleSizesSameOrderWeight', 7.0);
    }

    public function getNewCustomerWeight(): float
    {
        return (float) $this->get('newCustomerWeight', 3.0);
    }

    private function get(string $key, mixed $default = null): mixed
    {
        return $this->systemConfigService->get(self::CONFIG_PREFIX . $key) ?? $default;
    }
}