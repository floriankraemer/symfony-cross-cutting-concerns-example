<?php

declare(strict_types=1);

namespace App\Application\Orders\Decorators;

use App\Application\Orders\OrderServiceInterface;
use Psr\Log\LoggerInterface;

/**
 * Input Validation Decorator Pattern Implementation
 *
 * This decorator wraps an existing service and adds input validation as a
 * cross-cutting concern. It validates the order data before delegating to
 * the wrapped service, ensuring data integrity without modifying the original service.
 *
 * This demonstrates the Single Responsibility Principle - this decorator
 * has one job: validate input data.
 */
class OrderInputValidationDecorator implements OrderServiceInterface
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
     *     validationDecoratorApplied: true,
     *     validatedItemCount: int
     * }
     */
    public function processOrder(string $orderId, array $items, string $userId): array
    {
        $this->logger->info('[VALIDATION] Starting input validation', [
            'orderId' => $orderId,
            'itemCount' => count($items),
            'userId' => $userId,
        ]);

        // Validate all input parameters
        $this->assertOrderId($orderId);
        $this->assertUserId($userId);
        $this->assertItemsArray($items);

        // Validate each item structure and business rules
        foreach ($items as $index => $item) {
            $this->assertItemStructure($item, $index);
            $this->assertItemPrice($item, $index);
            $this->assertItemQuantity($item, $index);
            $this->assertItemBusinessRules($item, $index);
        }

        $this->logger->info('[VALIDATION] Input validation passed', [
            'orderId' => $orderId,
            'itemCount' => count($items),
            'userId' => $userId,
        ]);

        // All validation passed, delegate to the wrapped service
        $result = $this->innerService->processOrder($orderId, $items, $userId);

        // Add validation metadata to the result
        $result['validationDecoratorApplied'] = true;
        $result['validatedItemCount'] = count($items);

        return $result;
    }

    /**
     * Assert that the order ID is valid (non-empty string)
     *
     * @param string $orderId The order ID to validate
     * @throws \InvalidArgumentException If order ID is empty
     */
    private function assertOrderId(string $orderId): void
    {
        if (empty($orderId)) {
            $this->logger->warning('[VALIDATION] Invalid order ID', [
                'orderId' => $orderId,
            ]);
            throw new \InvalidArgumentException('Order ID must be a non-empty string');
        }
    }

    /**
     * Assert that the user ID is valid (non-empty string)
     *
     * @param string $userId The user ID to validate
     * @throws \InvalidArgumentException If user ID is empty
     */
    private function assertUserId(string $userId): void
    {
        if (empty($userId)) {
            $this->logger->warning('[VALIDATION] Invalid user ID', [
                'userId' => $userId,
            ]);
            throw new \InvalidArgumentException('User ID must be a non-empty string');
        }
    }

    /**
     * Assert that the items array is valid (non-empty array)
     *
     * @param array<int, array{name: string, price: float, quantity: int}> $items The items array to validate
     * @throws \InvalidArgumentException If items array is empty
     */
    private function assertItemsArray(array $items): void
    {
        if (empty($items)) {
            $this->logger->warning('[VALIDATION] Invalid items array', [
                'items' => $items,
            ]);
            throw new \InvalidArgumentException('Items must be a non-empty array');
        }
    }

    /**
     * Assert that an item has the correct structure (is an array)
     *
     * @param mixed $item The item to validate
     * @param int $index The index of the item for error reporting
     * @throws \InvalidArgumentException If item is not an array
     */
    private function assertItemStructure(mixed $item, int $index): void
    {
        if (!is_array($item)) {
            $this->logger->warning('[VALIDATION] Item is not an array', [
                'itemIndex' => $index,
                'item' => $item,
            ]);
            throw new \InvalidArgumentException("Item at index {$index} must be an array");
        }
    }

    /**
     * Assert that an item has a valid price (numeric and present)
     *
     * @param array{name: string, price: float, quantity: int} $item The item to validate
     * @param int $index The index of the item for error reporting
     * @throws \InvalidArgumentException If price is missing or not numeric
     */
    private function assertItemPrice(array $item, int $index): void
    {
        if (!isset($item['price']) || !is_numeric($item['price'])) {
            $this->logger->warning('[VALIDATION] Invalid price in item', [
                'itemIndex' => $index,
                'price' => $item['price'] ?? 'missing',
            ]);
            throw new \InvalidArgumentException("Item at index {$index} must have a valid numeric price");
        }
    }

    /**
     * Assert that an item has a valid quantity (numeric and present)
     *
     * @param array{name: string, price: float, quantity: int} $item The item to validate
     * @param int $index The index of the item for error reporting
     * @throws \InvalidArgumentException If quantity is missing or not numeric
     */
    private function assertItemQuantity(array $item, int $index): void
    {
        if (!isset($item['quantity']) || !is_numeric($item['quantity'])) {
            $this->logger->warning('[VALIDATION] Invalid quantity in item', [
                'itemIndex' => $index,
                'quantity' => $item['quantity'] ?? 'missing',
            ]);
            throw new \InvalidArgumentException("Item at index {$index} must have a valid numeric quantity");
        }
    }

    /**
     * Assert that an item follows business rules (positive price and quantity)
     *
     * @param array{name: string, price: float, quantity: int} $item The item to validate
     * @param int $index The index of the item for error reporting
     * @throws \InvalidArgumentException If business rules are violated
     */
    private function assertItemBusinessRules(array $item, int $index): void
    {
        // Assert positive price
        if ($item['price'] < 0) {
            $this->logger->warning('[VALIDATION] Negative price not allowed', [
                'itemIndex' => $index,
                'price' => $item['price'],
            ]);
            throw new \InvalidArgumentException("Item at index {$index} cannot have a negative price");
        }

        // Assert positive quantity
        if ($item['quantity'] <= 0) {
            $this->logger->warning('[VALIDATION] Invalid quantity (must be positive)', [
                'itemIndex' => $index,
                'quantity' => $item['quantity'],
            ]);
            throw new \InvalidArgumentException("Item at index {$index} must have a positive quantity");
        }
    }
}
