<?php

declare(strict_types=1);

namespace App\Tests\Business;

use App\Application\Orders\OrderService;
use PHPUnit\Framework\TestCase;

/**
 * Unit Tests for OrderService
 *
 * These are pure unit tests that test the core business logic
 * without any dependencies on the Symfony framework.
 */
class OrderServiceTest extends TestCase
{
    private OrderService $orderService;

    protected function setUp(): void
    {
        $this->orderService = new OrderService();
    }

    public function testProcessOrderCalculatesTotalCorrectly(): void
    {
        $orderId = 'TEST-001';
        $items = [
            ['name' => 'Product A', 'price' => 10.00, 'quantity' => 2],
            ['name' => 'Product B', 'price' => 5.50, 'quantity' => 3],
        ];

        $result = $this->orderService->processOrder($orderId, $items, 'user-123');

        $this->assertIsArray($result);
        $this->assertEquals(36.50, $result['total']);
        $this->assertEquals('user-123', $result['userId']);
    }

    public function testProcessOrderReturnsCorrectStructure(): void
    {
        $orderId = 'TEST-002';
        $items = [
            ['name' => 'Product A', 'price' => 25.00, 'quantity' => 1],
        ];

        $result = $this->orderService->processOrder($orderId, $items, 'admin');

        $this->assertArrayHasKey('orderId', $result);
        $this->assertArrayHasKey('items', $result);
        $this->assertArrayHasKey('total', $result);
        $this->assertArrayHasKey('status', $result);
        $this->assertArrayHasKey('timestamp', $result);
        $this->assertArrayHasKey('userId', $result);
    }

    public function testProcessOrderReturnsCorrectOrderId(): void
    {
        $orderId = 'TEST-003';
        $items = [
            ['name' => 'Product A', 'price' => 15.00, 'quantity' => 1],
        ];

        $result = $this->orderService->processOrder($orderId, $items, 'user-123');

        $this->assertEquals($orderId, $result['orderId']);
    }

    public function testProcessOrderReturnsProcessedStatus(): void
    {
        $orderId = 'TEST-004';
        $items = [
            ['name' => 'Product A', 'price' => 10.00, 'quantity' => 1],
        ];

        $result = $this->orderService->processOrder($orderId, $items, 'admin');

        $this->assertEquals('processed', $result['status']);
    }

    public function testProcessOrderIncludesTimestamp(): void
    {
        $orderId = 'TEST-005';
        $items = [
            ['name' => 'Product A', 'price' => 10.00, 'quantity' => 1],
        ];

        $result = $this->orderService->processOrder($orderId, $items, 'user-123');

        $this->assertNotEmpty($result['timestamp']);
        $this->assertMatchesRegularExpression(
            '/\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/',
            $result['timestamp']
        );
    }

    public function testProcessOrderWithMultipleItems(): void
    {
        $orderId = 'TEST-006';
        $items = [
            ['name' => 'Product A', 'price' => 29.99, 'quantity' => 2],
            ['name' => 'Product B', 'price' => 15.50, 'quantity' => 1],
            ['name' => 'Product C', 'price' => 99.99, 'quantity' => 1],
        ];

        $result = $this->orderService->processOrder($orderId, $items, 'admin');

        $expectedTotal = (29.99 * 2) + (15.50 * 1) + (99.99 * 1);
        $this->assertEquals($expectedTotal, $result['total']);
        $this->assertCount(3, $result['items']);
    }

    public function testProcessOrderWithEmptyItems(): void
    {
        $orderId = 'TEST-007';
        $items = [];

        $result = $this->orderService->processOrder($orderId, $items, 'user-123');

        $this->assertEquals(0, $result['total']);
        $this->assertEmpty($result['items']);
    }

    public function testProcessOrderWithDecimalPrices(): void
    {
        $orderId = 'TEST-008';
        $items = [
            ['name' => 'Product A', 'price' => 19.99, 'quantity' => 3],
            ['name' => 'Product B', 'price' => 0.99, 'quantity' => 5],
        ];

        $result = $this->orderService->processOrder($orderId, $items, 'admin');

        $expectedTotal = (19.99 * 3) + (0.99 * 5);
        $this->assertEquals($expectedTotal, $result['total']);
    }

    public function testProcessOrderPreservesItemData(): void
    {
        $orderId = 'TEST-009';
        $items = [
            ['name' => 'Product A', 'price' => 10.00, 'quantity' => 1],
            ['name' => 'Product B', 'price' => 20.00, 'quantity' => 2],
        ];

        $result = $this->orderService->processOrder($orderId, $items, 'user-123');

        $this->assertEquals($items, $result['items']);
    }

    public function testProcessOrderWithLargeQuantity(): void
    {
        $orderId = 'TEST-010';
        $items = [
            ['name' => 'Product A', 'price' => 1.00, 'quantity' => 1000],
        ];

        $result = $this->orderService->processOrder($orderId, $items, 'admin');

        $this->assertEquals(1000.00, $result['total']);
    }
}
