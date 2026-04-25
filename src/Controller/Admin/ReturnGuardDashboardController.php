<?php

declare(strict_types=1);

namespace ReturnGuard\Controller\Admin;

use ReturnGuard\Config\ReturnGuardConfigService;
use ReturnGuard\Core\Content\CategoryFlag\CategoryFlagEntity;
use ReturnGuard\Core\Content\CustomerFlag\CustomerFlagEntity;
use ReturnGuard\Core\Content\ProductFlag\ProductFlagEntity;
use ReturnGuard\Core\Content\RiskSnapshot\RiskSnapshotEntity;
use ReturnGuard\Service\Shared\ReturnGuardDashboardReader;
use Shopware\Core\Framework\Context;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route(defaults: ['_routeScope' => ['api']])]
class ReturnGuardDashboardController extends AbstractController
{
    public function __construct(
        private readonly ReturnGuardDashboardReader $dashboardReader,
        private readonly ReturnGuardConfigService $configService
    ) {
    }

    #[Route(
        path: '/api/_action/return-guard/dashboard',
        name: 'api.action.return_guard.dashboard',
        methods: ['GET']
    )]
    public function dashboard(Context $context): JsonResponse
    {
        $limit = $this->configService->getDashboardTopLimit() ?? 10;
        $highRiskThreshold = $this->configService->getHighRiskThreshold() ?? 70;

        $customerFlags = array_values(array_map(
            fn(CustomerFlagEntity $flag): array => $this->mapCustomerFlag($flag),
            $this->dashboardReader->getTopCustomerFlags($limit, $context)->getElements()
        ));

        $productFlags = array_values(array_map(
            fn(ProductFlagEntity $flag): array => $this->mapProductFlag($flag),
            $this->dashboardReader->getTopProductFlags($limit, $context)->getElements()
        ));

        $categoryFlags = array_values(array_map(
            fn(CategoryFlagEntity $flag): array => $this->mapCategoryFlag($flag),
            $this->dashboardReader->getTopCategoryFlags($limit, $context)->getElements()
        ));

        $latestSnapshots = array_values(array_map(
            fn(RiskSnapshotEntity $snapshot): array => $this->mapSnapshot($snapshot),
            $this->dashboardReader->getLatestSnapshots($limit, $context)->getElements()
        ));

        $highRiskCustomerFlags = array_values(array_filter(
            $customerFlags,
            static fn(array $flag): bool => (float) ($flag['score'] ?? 0.0) >= $highRiskThreshold
        ));

        $highRiskProductFlags = array_values(array_filter(
            $productFlags,
            static fn(array $flag): bool => (float) ($flag['score'] ?? 0.0) >= $highRiskThreshold
        ));

        $highRiskCategoryFlags = array_values(array_filter(
            $categoryFlags,
            static fn(array $flag): bool => (float) ($flag['score'] ?? 0.0) >= $highRiskThreshold
        ));

        return new JsonResponse([
            'overview' => [
                'highRiskCustomers' => count($highRiskCustomerFlags),
                'highRiskProducts' => count($highRiskProductFlags),
                'highRiskCategories' => count($highRiskCategoryFlags),
                'latestSnapshotCount' => count($latestSnapshots),
            ],
            'customerFlags' => $highRiskCustomerFlags,
            'productFlags' => $highRiskProductFlags,
            'categoryFlags' => $highRiskCategoryFlags,
            'latestSnapshots' => $latestSnapshots,
            'config' => [
                'highRiskThreshold' => $highRiskThreshold,
                'dashboardTopLimit' => $limit,
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function mapCustomerFlag(CustomerFlagEntity $flag): array
    {
        return [
            'id' => $flag->getId(),
            'customerId' => $flag->getCustomerId(),
            'customerEmail' => $flag->getCustomer()?->getEmail(),
            'flagType' => $flag->getFlagType(),
            'flagValue' => $flag->getFlagValue(),
            'score' => $flag->getScore(),
            'reason' => $flag->getReason(),
            'metadata' => $flag->getMetadata(),
            'createdAt' => $flag->getCreatedAt()?->format(\DATE_ATOM),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapProductFlag(ProductFlagEntity $flag): array
    {
        return [
            'id' => $flag->getId(),
            'productId' => $flag->getProductId(),
            'productVersionId' => $flag->getProductVersionId(),
            'productName' => $flag->getProduct()?->getTranslation('name'),
            'flagType' => $flag->getFlagType(),
            'flagValue' => $flag->getFlagValue(),
            'score' => $flag->getScore(),
            'reason' => $flag->getReason(),
            'metadata' => $flag->getMetadata(),
            'createdAt' => $flag->getCreatedAt()?->format(\DATE_ATOM),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapCategoryFlag(CategoryFlagEntity $flag): array
    {
        return [
            'id' => $flag->getId(),
            'categoryId' => $flag->getCategoryId(),
            'categoryVersionId' => $flag->getCategoryVersionId(),
            'categoryName' => $flag->getCategory()?->getTranslation('name'),
            'flagType' => $flag->getFlagType(),
            'flagValue' => $flag->getFlagValue(),
            'score' => $flag->getScore(),
            'reason' => $flag->getReason(),
            'metadata' => $flag->getMetadata(),
            'createdAt' => $flag->getCreatedAt()?->format(\DATE_ATOM),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapSnapshot(RiskSnapshotEntity $snapshot): array
    {
        return [
            'id' => $snapshot->getId(),
            'snapshotType' => $snapshot->getSnapshotType(),
            'riskLevel' => $snapshot->getRiskLevel(),
            'score' => $snapshot->getScore(),
            'isLatest' => $snapshot->getIsLatest(),
            'customerId' => $snapshot->getCustomerId(),
            'orderId' => $snapshot->getOrderId(),
            'productId' => $snapshot->getProductId(),
            'signals' => $snapshot->getSignals(),
            'createdAt' => $snapshot->getCreatedAt()?->format(\DATE_ATOM),
        ];
    }
}