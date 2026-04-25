<?php

declare(strict_types=1);

namespace ReturnGuard\Service\Category;

use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use ReturnGuard\Config\ReturnGuardConfigService;
use ReturnGuard\Service\RiskScoringService;

class CategoryScoringRunner
{
    public function __construct(
        private readonly Connection $connection,
        private readonly LoggerInterface $logger,
        private readonly ReturnGuardConfigService $configService,
        private readonly RiskScoringService $riskScoringService,
        private readonly CategorySnapshotWriter $snapshotWriter
    ) {
    }

    public function run(): void
    {
        $categories = $this->fetchCategoriesWithOrderHistory();
        $minimumOrders = $this->configService->getMinimumOrdersForPatternAnalysis();

        foreach ($categories as $category) {
            $categoryId = $category['category_id'];
            $categoryVersionId = $category['category_version_id'];

            if ($categoryId === null || $categoryVersionId === null) {
                continue;
            }

            $categoryOrderHistory = $this->fetchCategoryOrderHistory($categoryId, $categoryVersionId);

            if (count($categoryOrderHistory) < $minimumOrders) {
                continue;
            }

            $signals = $this->buildCategorySignals($categoryOrderHistory);
            $score = $this->riskScoringService->calculateOrderRisk($signals);
            $riskLevel = $this->riskScoringService->classify($score);

            $signals['debug']['calculation'] = [
                'score' => $score,
                'risk_level' => $riskLevel,
                'score_breakdown' => $this->buildScoreBreakdown($signals),
            ];

            $this->snapshotWriter->writeSnapshot($categoryId, $categoryVersionId, $score, $riskLevel, $signals);
            $this->writeCategoryFlags($categoryId, $categoryVersionId, $score, $riskLevel, $signals);

            $this->logger->info('ReturnGuard category score calculated.', [
                'categoryId' => $categoryId,
                'categoryVersionId' => $categoryVersionId,
                'score' => $score,
                'riskLevel' => $riskLevel,
                'categoryReturnRate' => $signals['category_return_rate'],
                'categoryCancelRate' => $signals['category_cancel_rate'],
            ]);
        }
    }

    /**
     * @return array<int, array{category_id: string|null, category_version_id: string|null}>
     */
    private function fetchCategoriesWithOrderHistory(): array
    {
        $sql = <<<'SQL'
            SELECT DISTINCT
                LOWER(HEX(pc.category_id)) AS category_id,
                LOWER(HEX(pc.category_version_id)) AS category_version_id
            FROM `order_line_item` oli
            INNER JOIN `product_category_tree` pc
                ON pc.product_id = oli.product_id
                AND pc.product_version_id = oli.product_version_id
            WHERE oli.type = 'product'
              AND oli.product_id IS NOT NULL
              AND oli.product_version_id IS NOT NULL
            LIMIT 500
        SQL;

        /** @var array<int, array{category_id: string|null, category_version_id: string|null}> $result */
        $result = $this->connection->fetchAllAssociative($sql);

        return $result;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchCategoryOrderHistory(string $categoryId, string $categoryVersionId): array
    {
        $sql = <<<'SQL'
            SELECT
                LOWER(HEX(o.id)) AS order_id,
                oli.quantity,
                oli.unit_price,
                o.created_at,
                CASE
                    WHEN LOWER(order_state.technical_name) IN ('cancelled', 'canceled')
                    THEN 1
                    ELSE 0
                END AS cancelled,
                CASE
                    WHEN MAX(
                        CASE
                            WHEN LOWER(delivery_state.technical_name) IN ('returned', 'returned_partially')
                            THEN 1
                            ELSE 0
                        END
                    ) = 1
                    THEN 1
                    ELSE 0
                END AS returned
            FROM `order_line_item` oli
            INNER JOIN `order` o
                ON o.id = oli.order_id
            INNER JOIN `product_category_tree` pc
                ON pc.product_id = oli.product_id
                AND pc.product_version_id = oli.product_version_id
            LEFT JOIN `state_machine_state` order_state
                ON order_state.id = o.state_id
            LEFT JOIN `order_delivery` od
                ON od.order_id = o.id
            LEFT JOIN `state_machine_state` delivery_state
                ON delivery_state.id = od.state_id
            WHERE oli.type = 'product'
              AND pc.category_id = UNHEX(:categoryId)
              AND pc.category_version_id = UNHEX(:categoryVersionId)
            GROUP BY o.id, oli.quantity, oli.unit_price, o.created_at, order_state.technical_name
            ORDER BY o.created_at DESC
        SQL;

        $rows = $this->connection->fetchAllAssociative($sql, [
            'categoryId' => $categoryId,
            'categoryVersionId' => $categoryVersionId,
        ]);

        return array_map(
            static fn(array $row): array => [
                'order_id' => $row['order_id'] ?? null,
                'quantity' => isset($row['quantity']) ? (int) $row['quantity'] : 0,
                'unit_price' => isset($row['unit_price']) ? (float) $row['unit_price'] : 0.0,
                'created_at' => $row['created_at'] ?? null,
                'cancelled' => (bool) ($row['cancelled'] ?? false),
                'returned' => (bool) ($row['returned'] ?? false),
            ],
            $rows
        );
    }

    /**
     * @param array<int, array<string, mixed>> $categoryOrderHistory
     * @return array<string, mixed>
     */
    private function buildCategorySignals(array $categoryOrderHistory): array
    {
        $totalOrders = count($categoryOrderHistory);
        $returnedOrders = $this->countReturnedOrders($categoryOrderHistory);
        $cancelledOrders = $this->countCancelledOrders($categoryOrderHistory);

        return [
            'customer_return_rate' => 0.0,
            'customer_cancel_rate' => 0.0,
            'product_return_rate' => 0.0,
            'product_cancel_rate' => 0.0,
            'category_return_rate' => $totalOrders > 0 ? $returnedOrders / $totalOrders : 0.0,
            'category_cancel_rate' => $totalOrders > 0 ? $cancelledOrders / $totalOrders : 0.0,
            'high_discount_order' => false,
            'multiple_sizes_same_order' => false,
            'new_customer' => false,
            'total_orders' => $totalOrders,
            'returned_orders' => $returnedOrders,
            'cancelled_orders' => $cancelledOrders,
            'average_unit_price' => $this->calculateAverageUnitPrice($categoryOrderHistory),
            'debug' => [
                'entity_type' => 'category',
                'thresholds' => [
                    'minimum_orders' => $this->configService->getMinimumOrdersForPatternAnalysis(),
                    'high_risk_threshold' => $this->configService->getHighRiskThreshold(),
                    'medium_risk_threshold' => $this->configService->getMediumRiskThreshold(),
                ],
                'weights' => $this->getWeightDebugPayload(),
            ],
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $orderHistory
     */
    private function countReturnedOrders(array $orderHistory): int
    {
        return count(array_filter(
            $orderHistory,
            static fn(array $order): bool => (bool) ($order['returned'] ?? false)
        ));
    }

    /**
     * @param array<int, array<string, mixed>> $orderHistory
     */
    private function countCancelledOrders(array $orderHistory): int
    {
        return count(array_filter(
            $orderHistory,
            static fn(array $order): bool => (bool) ($order['cancelled'] ?? false)
        ));
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    private function calculateAverageUnitPrice(array $rows): float
    {
        if ($rows === []) {
            return 0.0;
        }

        $sum = array_sum(array_map(
            static fn(array $row): float => (float) ($row['unit_price'] ?? 0.0),
            $rows
        ));

        return round($sum / count($rows), 2);
    }

    /**
     * @return array<string, float>
     */
    private function getWeightDebugPayload(): array
    {
        return [
            'customer_return_rate_weight' => $this->configService->getCustomerReturnRateWeight(),
            'customer_cancel_rate_weight' => $this->configService->getCustomerCancelRateWeight(),
            'product_return_rate_weight' => $this->configService->getProductReturnRateWeight(),
            'product_cancel_rate_weight' => $this->configService->getProductCancelRateWeight(),
            'category_return_rate_weight' => $this->configService->getCategoryReturnRateWeight(),
            'category_cancel_rate_weight' => $this->configService->getCategoryCancelRateWeight(),
            'high_discount_order_weight' => $this->configService->getHighDiscountOrderWeight(),
            'multiple_sizes_same_order_weight' => $this->configService->getMultipleSizesSameOrderWeight(),
            'new_customer_weight' => $this->configService->getNewCustomerWeight(),
        ];
    }

    /**
     * @param array<string, mixed> $signals
     * @return array<string, float>
     */
    private function buildScoreBreakdown(array $signals): array
    {
        return [
            'customer_return_rate' => round(((float) ($signals['customer_return_rate'] ?? 0.0)) * $this->configService->getCustomerReturnRateWeight(), 4),
            'customer_cancel_rate' => round(((float) ($signals['customer_cancel_rate'] ?? 0.0)) * $this->configService->getCustomerCancelRateWeight(), 4),
            'product_return_rate' => round(((float) ($signals['product_return_rate'] ?? 0.0)) * $this->configService->getProductReturnRateWeight(), 4),
            'product_cancel_rate' => round(((float) ($signals['product_cancel_rate'] ?? 0.0)) * $this->configService->getProductCancelRateWeight(), 4),
            'category_return_rate' => round(((float) ($signals['category_return_rate'] ?? 0.0)) * $this->configService->getCategoryReturnRateWeight(), 4),
            'category_cancel_rate' => round(((float) ($signals['category_cancel_rate'] ?? 0.0)) * $this->configService->getCategoryCancelRateWeight(), 4),
            'high_discount_order' => ((bool) ($signals['high_discount_order'] ?? false)) ? $this->configService->getHighDiscountOrderWeight() : 0.0,
            'multiple_sizes_same_order' => ((bool) ($signals['multiple_sizes_same_order'] ?? false)) ? $this->configService->getMultipleSizesSameOrderWeight() : 0.0,
            'new_customer' => ((bool) ($signals['new_customer'] ?? false)) ? $this->configService->getNewCustomerWeight() : 0.0,
        ];
    }

    /**
     * @param array<string, mixed> $signals
     */
    private function writeCategoryFlags(
        string $categoryId,
        string $categoryVersionId,
        float $score,
        string $riskLevel,
        array $signals
    ): void {
        if (($signals['category_return_rate'] ?? 0.0) >= $this->configService->getCategoryReturnRateFlagThreshold()) {
            $this->snapshotWriter->upsertFlag(
                $categoryId,
                $categoryVersionId,
                'high_return_category',
                true,
                $score,
                'Category has a high return rate.',
                ['category_return_rate' => $signals['category_return_rate'], 'signals' => $signals]
            );
        }

        if (($signals['category_cancel_rate'] ?? 0.0) >= $this->configService->getCategoryCancelRateFlagThreshold()) {
            $this->snapshotWriter->upsertFlag(
                $categoryId,
                $categoryVersionId,
                'high_cancel_category',
                true,
                $score,
                'Category has a high cancel rate.',
                ['category_cancel_rate' => $signals['category_cancel_rate'], 'signals' => $signals]
            );
        }

        if ($riskLevel === 'high') {
            $this->snapshotWriter->upsertFlag(
                $categoryId,
                $categoryVersionId,
                'high_risk_category',
                true,
                $score,
                'Category is classified as high risk.',
                ['risk_level' => $riskLevel, 'signals' => $signals]
            );
        }
    }
}