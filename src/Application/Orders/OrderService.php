<?php

declare(strict_types=1);

namespace App\Application\Orders;

class OrderService implements OrderServiceInterface
{
    /**
     * @param array<int, array{name: string, price: float, quantity: int}> $items
     * @return array{
     *     orderId: string,
     *     items: array<int, array{name: string, price: float, quantity: int}>,
     *     total: float,
     *     status: string,
     *     timestamp: string,
     *     userId: string
     * }
     */
    public function processOrder(string $orderId, array $items, string $userId): array
    {
        // Simulate order processing
        $total = 0;
        foreach ($items as $item) {
            // Handle missing keys gracefully - use default values if keys are missing
            $price = $item['price'] ?? 0;
            $quantity = $item['quantity'] ?? 0;
            $total += $price * $quantity;
        }

        return [
            'orderId' => $orderId,
            'items' => $items,
            'total' => $total,
            'status' => 'processed',
            'timestamp' => date('Y-m-d H:i:s'),
            'userId' => $userId,
        ];
    }
}
