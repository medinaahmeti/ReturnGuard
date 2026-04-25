<?php

declare(strict_types=1);

namespace ReturnGuard\Service\Customer;

use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use ReturnGuard\Config\ReturnGuardConfigService;
use ReturnGuard\Service\OrderPatternAnalyzer;
use ReturnGuard\Service\RiskScoringService;

class CustomerScoringRunner
{
    public function __construct(
        private readonly Connection $connection,
        private readonly LoggerInterface $logger,
        private readonly ReturnGuardConfigService $configService,
        private readonly OrderPatternAnalyzer $orderPatternAnalyzer,
        private readonly RiskScoringService $riskScoringService,
        private readonly CustomerSnapshotWriter $snapshotWriter
    ) {
    }

    public function run(): void
    {
        $customers = $this->fetchCustomersWithOrderHistory();
        $minimumOrders = $this->configService->getMinimumOrdersForPatternAnalysis();
        $multipleSizesThreshold = $this->configService->getMultipleSizesFrequencyThreshold();
        $newCustomerOrderThreshold = $this->configService->getNewCustomerOrderThreshold();

        foreach ($customers as $customer) {
            $customerId = $customer['customer_id'];

            if ($customerId === null) {
                continue;
            }

            $orderHistory = $this->fetchCustomerOrderHistory($customerId);

            if (count($orderHistory) < $minimumOrders) {
                continue;
            }

            $patterns = $this->orderPatternAnalyzer->analyze($orderHistory);
            $sizeHeuristics = $this->buildCustomerSizeHeuristics($orderHistory);

            $signals = [
                'customer_return_rate' => $patterns['customer_return_rate'] ?? 0.0,
                'customer_cancel_rate' => $patterns['customer_cancel_rate'] ?? 0.0,
                'product_return_rate' => 0.0,
                'product_cancel_rate' => 0.0,
                'category_return_rate' => 0.0,
                'category_cancel_rate' => 0.0,
                'high_discount_order' => false,
                'multiple_sizes_same_order' => $sizeHeuristics['multiple_sizes_frequency'] >= $multipleSizesThreshold,
                'new_customer' => count($orderHistory) < $newCustomerOrderThreshold,
                'total_orders' => count($orderHistory),
                'returned_orders' => $this->countReturnedOrders($orderHistory),
                'cancelled_orders' => $this->countCancelledOrders($orderHistory),
                'debug' => [
                    'entity_type' => 'customer',
                    'size_heuristics' => $sizeHeuristics,
                    'patterns' => $patterns,
                    'thresholds' => [
                        'minimum_orders' => $minimumOrders,
                        'multiple_sizes_frequency' => $multipleSizesThreshold,
                        'new_customer_order_threshold' => $newCustomerOrderThreshold,
                        'high_risk_threshold' => $this->configService->getHighRiskThreshold(),
                        'medium_risk_threshold' => $this->configService->getMediumRiskThreshold(),
                    ],
                    'weights' => $this->getWeightDebugPayload(),
                ],
            ];

            $score = $this->riskScoringService->calculateOrderRisk($signals);
            $riskLevel = $this->riskScoringService->classify($score);

            $signals['debug']['calculation'] = [
                'score' => $score,
                'risk_level' => $riskLevel,
                'score_breakdown' => $this->buildScoreBreakdown($signals),
            ];

            $this->snapshotWriter->writeSnapshot($customerId, $score, $riskLevel, $signals);
            $this->writeCustomerFlags($customerId, $patterns, $score, $riskLevel, $signals);

            $this->logger->info('ReturnGuard customer score calculated.', [
                'customerId' => $customerId,
                'score' => $score,
                'riskLevel' => $riskLevel,
                'returnedOrders' => $signals['returned_orders'],
                'cancelledOrders' => $signals['cancelled_orders'],
                'multipleSizesFrequency' => $sizeHeuristics['multiple_sizes_frequency'],
                'variantSwitchFrequency' => $sizeHeuristics['variant_switch_frequency'],
            ]);
        }
    }

    /**
     * @return array<int, array{customer_id: string|null}>
     */
    private function fetchCustomersWithOrderHistory(): array
    {
        $sql = <<<'SQL'
            SELECT DISTINCT LOWER(HEX(o.order_customer_id)) AS customer_id
            FROM `order` o
            WHERE o.order_customer_id IS NOT NULL
            ORDER BY o.created_at DESC
            LIMIT 500
        SQL;

        /** @var array<int, array{customer_id: string|null}> $result */
        $result = $this->connection->fetchAllAssociative($sql);

        return $result;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchCustomerOrderHistory(string $customerId): array
    {
        $sql = <<<'SQL'
            SELECT
                LOWER(HEX(o.id)) AS order_id,
                o.amount_total,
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
                END AS returned,
                COUNT(product_line_item.id) AS product_line_count,
                COUNT(DISTINCT COALESCE(product_line_item.referenced_id, LOWER(HEX(product_line_item.product_id)))) AS distinct_product_reference_count,
                COUNT(DISTINCT COALESCE(parent_product.id, product_line_item.product_id)) AS distinct_parent_product_count,
                COUNT(DISTINCT product_line_item.product_id) AS distinct_variant_count
            FROM `order` o
            LEFT JOIN `state_machine_state` order_state
                ON order_state.id = o.state_id
            LEFT JOIN `order_delivery` od
                ON od.order_id = o.id
            LEFT JOIN `state_machine_state` delivery_state
                ON delivery_state.id = od.state_id
            LEFT JOIN `order_line_item` product_line_item
                ON product_line_item.order_id = o.id
                AND product_line_item.type = 'product'
                AND product_line_item.product_id IS NOT NULL
            LEFT JOIN `product` variant_product
                ON variant_product.id = product_line_item.product_id
                AND variant_product.version_id = product_line_item.product_version_id
            LEFT JOIN `product` parent_product
                ON parent_product.id = variant_product.parent_id
                AND parent_product.version_id = variant_product.parent_version_id
            WHERE o.order_customer_id = UNHEX(:customerId)
            GROUP BY o.id, o.amount_total, o.created_at, order_state.technical_name
            ORDER BY o.created_at DESC
        SQL;

        $rows = $this->connection->fetchAllAssociative($sql, [
            'customerId' => $customerId,
        ]);

        return array_map(
            static fn(array $row): array => [
                'order_id' => $row['order_id'] ?? null,
                'amount_total' => isset($row['amount_total']) ? (float) $row['amount_total'] : 0.0,
                'created_at' => $row['created_at'] ?? null,
                'cancelled' => (bool) ($row['cancelled'] ?? false),
                'returned' => (bool) ($row['returned'] ?? false),
                'product_line_count' => isset($row['product_line_count']) ? (int) $row['product_line_count'] : 0,
                'distinct_product_reference_count' => isset($row['distinct_product_reference_count']) ? (int) $row['distinct_product_reference_count'] : 0,
                'distinct_parent_product_count' => isset($row['distinct_parent_product_count']) ? (int) $row['distinct_parent_product_count'] : 0,
                'distinct_variant_count' => isset($row['distinct_variant_count']) ? (int) $row['distinct_variant_count'] : 0,
                'multiple_sizes' => (
                    (isset($row['distinct_parent_product_count']) ? (int) $row['distinct_parent_product_count'] : 0) > 0
                    && (isset($row['distinct_variant_count']) ? (int) $row['distinct_variant_count'] : 0)
                    > (isset($row['distinct_parent_product_count']) ? (int) $row['distinct_parent_product_count'] : 0)
                ),
            ],
            $rows
        );
    }

    /**
     * @param array<int, array<string, mixed>> $orderHistory
     * @return array<string, float>
     */
    private function buildCustomerSizeHeuristics(array $orderHistory): array
    {
        $totalOrders = count($orderHistory);

        if ($totalOrders === 0) {
            return [
                'multiple_sizes_frequency' => 0.0,
                'variant_switch_frequency' => 0.0,
                'avg_product_line_count' => 0.0,
            ];
        }

        $multiSizeOrders = 0;
        $variantSwitchOrders = 0;
        $productLineCountTotal = 0;

        foreach ($orderHistory as $order) {
            $productLineCountTotal += (int) ($order['product_line_count'] ?? 0);

            if ((bool) ($order['multiple_sizes'] ?? false)) {
                ++$multiSizeOrders;
            }

            $distinctParentProductCount = (int) ($order['distinct_parent_product_count'] ?? 0);
            $distinctVariantCount = (int) ($order['distinct_variant_count'] ?? 0);

            if ($distinctParentProductCount > 0 && $distinctVariantCount > $distinctParentProductCount) {
                ++$variantSwitchOrders;
            }
        }

        return [
            'multiple_sizes_frequency' => round($multiSizeOrders / $totalOrders, 4),
            'variant_switch_frequency' => round($variantSwitchOrders / $totalOrders, 4),
            'avg_product_line_count' => round($productLineCountTotal / $totalOrders, 2),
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
     * @param array<string, float> $patterns
     * @param array<string, mixed> $signals
     */
    private function writeCustomerFlags(
        string $customerId,
        array $patterns,
        float $score,
        string $riskLevel,
        array $signals
    ): void {
        if (($patterns['customer_return_rate'] ?? 0.0) >= $this->configService->getCustomerReturnRateFlagThreshold()) {
            $this->snapshotWriter->upsertFlag(
                $customerId,
                'high_return_rate',
                true,
                $score,
                'Customer has a high return rate.',
                ['customer_return_rate' => $patterns['customer_return_rate'], 'signals' => $signals]
            );
        }

        if (($patterns['customer_cancel_rate'] ?? 0.0) >= $this->configService->getCustomerCancelRateFlagThreshold()) {
            $this->snapshotWriter->upsertFlag(
                $customerId,
                'high_cancel_rate',
                true,
                $score,
                'Customer has a high cancel rate.',
                ['customer_cancel_rate' => $patterns['customer_cancel_rate'], 'signals' => $signals]
            );
        }

        if (($signals['debug']['size_heuristics']['multiple_sizes_frequency'] ?? 0.0) >= $this->configService->getMultipleSizesFrequencyThreshold()) {
            $this->snapshotWriter->upsertFlag(
                $customerId,
                'frequent_size_switcher',
                true,
                $score,
                'Customer frequently orders sibling variants or multiple sizes in the same order.',
                ['size_heuristics' => $signals['debug']['size_heuristics'], 'signals' => $signals]
            );
        }

        if ($riskLevel === 'high') {
            $this->snapshotWriter->upsertFlag(
                $customerId,
                'high_risk_customer',
                true,
                $score,
                'Customer is classified as high risk.',
                ['risk_level' => $riskLevel, 'signals' => $signals]
            );
        }
    }
}