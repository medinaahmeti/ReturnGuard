<?php

declare(strict_types=1);

namespace ReturnGuard\Service;

class OrderPatternAnalyzer
{
    /**
     * @param array<int, array<string, mixed>> $orderHistory
     *
     * @return array<string, float>
     */
    public function analyze(array $orderHistory): array
    {
        $totalOrders = count($orderHistory);
        $returnedOrders = 0;
        $cancelledOrders = 0;
        $multiSizeOrders = 0;

        foreach ($orderHistory as $order) {
            if (($order['returned'] ?? false) === true) {
                ++$returnedOrders;
            }

            if (($order['cancelled'] ?? false) === true) {
                ++$cancelledOrders;
            }

            if (($order['multiple_sizes'] ?? false) === true) {
                ++$multiSizeOrders;
            }
        }

        if ($totalOrders === 0) {
            return [
                'customer_return_rate' => 0.0,
                'customer_cancel_rate' => 0.0,
                'multiple_sizes_frequency' => 0.0,
            ];
        }

        return [
            'customer_return_rate' => $returnedOrders / $totalOrders,
            'customer_cancel_rate' => $cancelledOrders / $totalOrders,
            'multiple_sizes_frequency' => $multiSizeOrders / $totalOrders,
        ];
    }
}