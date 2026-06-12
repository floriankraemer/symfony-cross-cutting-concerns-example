<?php

declare(strict_types=1);

namespace App\Application\Orders\Decorators;

use App\Application\Orders\OrderServiceInterface;
use Psr\Log\LoggerInterface;

/**
 * Logging Decorator Pattern Implementation
 *
 * The decorator wraps an existing service and enhances it with logging and
 * performance monitoring (cross-cutting concerns) without modifying the original service.
 * Multiple decorators can be chained together.
 *
 * This decorator focuses solely on:
 * - Logging method entry and exit
 * - Performance monitoring (execution time)
 * - Error logging
 *
 * Input validation is handled by OrderInputValidationDecorator.
 * Authorization is handled by OrderServiceAuthorizationDecorator or OrderServiceProxy.
 */
class OrderServiceLoggingDecorator implements OrderServiceInterface
{
    public function __construct(
        private readonly OrderServiceInterface $innerService,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @param array<int, array{name: string, price: float, quantity: int}> $items
     * @return array{
     *     orderId: string,
     *     items: array<int, array{name: string, price: float, quantity: int}>,
     *     total: float,
     *     status: string,
     *     timestamp: string,
     *     userId: string,
     *     executionTime: float,
     *     loggingDecoratorApplied: true
     * }
     */
    public function processOrder(string $orderId, array $items, string $userId): array
    {
        // Pre-processing: logging and performance monitoring
        $this->logger->info('[LOGGING] Starting order processing', [
            'orderId' => $orderId,
            'itemCount' => count($items),
            'userId' => $userId,
        ]);

        $startTime = microtime(true);

        try {
            // Delegate to the wrapped service (validation should be handled by another decorator)
            $result = $this->innerService->processOrder($orderId, $items, $userId);

            // Post-processing: performance monitoring and logging
            $executionTime = microtime(true) - $startTime;
            $this->logger->info('[LOGGING] Order processing completed', [
                'orderId' => $orderId,
                'total' => $result['total'],
                'executionTime' => round($executionTime * 1000, 2) . 'ms',
                'userId' => $userId,
            ]);

            // Enhance the result with performance data
            $result['executionTime'] = $executionTime;
            $result['loggingDecoratorApplied'] = true;

            return $result;
        } catch (\Exception $e) {
            $executionTime = microtime(true) - $startTime;
            $this->logger->error('[LOGGING] Order processing failed', [
                'orderId' => $orderId,
                'error' => $e->getMessage(),
                'executionTime' => round($executionTime * 1000, 2) . 'ms',
                'userId' => $userId,
            ]);
            throw $e;
        }
    }
}
