<?php

declare(strict_types=1);

namespace App\Application\Orders;

/**
 * Interface for order processing services
 *
 * Authorization:
 * Both Proxy and Decorator patterns use Symfony Security with roles (ROLE_ORDER_PROCESSOR)
 * - Users 'user-123' and 'admin' have ROLE_ORDER_PROCESSOR (configured in security.yaml)
 * - OrderProcessingVoter checks for ROLE_ORDER_PROCESSOR
 */
interface OrderServiceInterface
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
    public function processOrder(string $orderId, array $items, string $userId): array;
}
