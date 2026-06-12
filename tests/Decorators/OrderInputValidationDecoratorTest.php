<?php

declare(strict_types=1);

namespace App\Tests\Decorators;

use App\Application\Orders\Decorators\OrderInputValidationDecorator;
use App\Application\Orders\OrderService;
use App\Application\Orders\OrderServiceInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Integration Tests for OrderInputValidationDecorator
 *
 * These tests verify that the Input Validation Decorator correctly:
 * - Validates order ID format
 * - Validates user ID format
 * - Validates items array structure
 * - Validates individual item properties
 * - Validates business rules (positive prices, quantities)
 * - Logs validation attempts
 * - Delegates to inner service when validation passes
 * - Throws appropriate exceptions when validation fails
 */
class OrderInputValidationDecoratorTest extends TestCase
{
    private LoggerInterface $logger;
    private OrderServiceInterface $innerService;

    protected function setUp(): void
    {
        $this->logger = $this->createStub(LoggerInterface::class);
        $this->innerService = new OrderService();
    }

    public function testProcessOrderValidatesOrderId(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('warning')
            ->with($this->stringContains('Invalid order ID'));

        $decorator = new \App\Application\Orders\Decorators\OrderInputValidationDecorator($this->innerService, $logger);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Order ID must be a non-empty string');

        $decorator->processOrder('', [
            ['name' => 'Product A', 'price' => 10.00, 'quantity' => 1],
        ], 'user-123');
    }

    public function testProcessOrderValidatesUserId(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('warning')
            ->with($this->stringContains('Invalid user ID'));

        $decorator = new \App\Application\Orders\Decorators\OrderInputValidationDecorator($this->innerService, $logger);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('User ID must be a non-empty string');

        $decorator->processOrder('TEST-001', [
            ['name' => 'Product A', 'price' => 10.00, 'quantity' => 1],
        ], '');
    }

    public function testProcessOrderValidatesEmptyItems(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('warning')
            ->with($this->stringContains('Invalid items array'));

        $decorator = new \App\Application\Orders\Decorators\OrderInputValidationDecorator($this->innerService, $logger);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Items must be a non-empty array');

        $decorator->processOrder('TEST-002', [], 'user-123');
    }

    public function testProcessOrderValidatesItemStructure(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('warning')
            ->with($this->stringContains('Invalid price in item'));

        $decorator = new \App\Application\Orders\Decorators\OrderInputValidationDecorator($this->innerService, $logger);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('must have a valid numeric price');

        $decorator->processOrder('TEST-003', [
            ['name' => 'Product A'], // Missing price
        ], 'user-123');
    }

    public function testProcessOrderValidatesNegativePrice(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('warning')
            ->with($this->stringContains('Negative price not allowed'));

        $decorator = new \App\Application\Orders\Decorators\OrderInputValidationDecorator($this->innerService, $logger);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('cannot have a negative price');

        $decorator->processOrder('TEST-004', [
            ['name' => 'Product A', 'price' => -10.00, 'quantity' => 1],
        ], 'user-123');
    }

    public function testProcessOrderValidatesZeroQuantity(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('warning')
            ->with($this->stringContains('Invalid quantity (must be positive)'));

        $decorator = new OrderInputValidationDecorator($this->innerService, $logger);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('must have a positive quantity');

        $decorator->processOrder('TEST-005', [
            ['name' => 'Product A', 'price' => 10.00, 'quantity' => 0],
        ], 'user-123');
    }

    public function testProcessOrderWithValidData(): void
    {
        $logCalls = [];
        $this->logger->method('info')
            ->willReturnCallback(function ($message, $context) use (&$logCalls) {
                $logCalls[] = $message;
            });

        $decorator = new \App\Application\Orders\Decorators\OrderInputValidationDecorator($this->innerService, $this->logger);

        $result = $decorator->processOrder('TEST-006', [
            ['name' => 'Product A', 'price' => 10.00, 'quantity' => 2],
            ['name' => 'Product B', 'price' => 15.50, 'quantity' => 1],
        ], 'user-123');

        $this->assertArrayHasKey('orderId', $result);
        $this->assertArrayHasKey('validationDecoratorApplied', $result);
        $this->assertArrayHasKey('validatedItemCount', $result);
        $this->assertTrue($result['validationDecoratorApplied']);
        $this->assertEquals(2, $result['validatedItemCount']);
        $this->assertEquals('TEST-006', $result['orderId']);
        $this->assertEquals(35.50, $result['total']); // (10.00 * 2) + (15.50 * 1)

        // Verify logging
        $this->assertStringContainsString('Starting input validation', $logCalls[0]);
        $this->assertStringContainsString('Input validation passed', $logCalls[1]);
    }

    public function testProcessOrderLogsValidationContext(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->exactly(2))
            ->method('info')
            ->willReturnCallback(function ($message, $context) {
                if (str_contains($message, 'Starting')) {
                    $this->assertArrayHasKey('orderId', $context);
                    $this->assertArrayHasKey('itemCount', $context);
                    $this->assertArrayHasKey('userId', $context);
                    $this->assertEquals('TEST-007', $context['orderId']);
                    $this->assertEquals(1, $context['itemCount']);
                    $this->assertEquals('admin', $context['userId']);
                } elseif (str_contains($message, 'passed')) {
                    $this->assertArrayHasKey('orderId', $context);
                    $this->assertArrayHasKey('itemCount', $context);
                    $this->assertArrayHasKey('userId', $context);
                }
            });

        $decorator = new \App\Application\Orders\Decorators\OrderInputValidationDecorator($this->innerService, $logger);
        $decorator->processOrder('TEST-007', [
            ['name' => 'Product A', 'price' => 25.00, 'quantity' => 1],
        ], 'admin');
    }

    public function testProcessOrderWithMultipleItems(): void
    {
        $decorator = new \App\Application\Orders\Decorators\OrderInputValidationDecorator($this->innerService, $this->logger);

        $items = [
            ['name' => 'Product A', 'price' => 29.99, 'quantity' => 2],
            ['name' => 'Product B', 'price' => 15.50, 'quantity' => 1],
            ['name' => 'Product C', 'price' => 99.99, 'quantity' => 1],
        ];

        $result = $decorator->processOrder('TEST-008', $items, 'user-123');

        $expectedTotal = (29.99 * 2) + (15.50 * 1) + (99.99 * 1);
        $this->assertEquals($expectedTotal, $result['total']);
        $this->assertTrue($result['validationDecoratorApplied']);
        $this->assertEquals(3, $result['validatedItemCount']);
    }

    public function testProcessOrderDelegatesToInnerService(): void
    {
        $mockInnerService = $this->createMock(OrderServiceInterface::class);
        $mockInnerService->expects($this->once())
            ->method('processOrder')
            ->with('TEST-009', $this->anything(), 'user-123')
            ->willReturn([
                'orderId' => 'TEST-009',
                'items' => [],
                'total' => 100.00,
                'status' => 'processed',
                'timestamp' => '2025-10-05 12:00:00',
                'userId' => 'user-123',
            ]);

        $decorator = new \App\Application\Orders\Decorators\OrderInputValidationDecorator($mockInnerService, $this->logger);
        $result = $decorator->processOrder('TEST-009', [
            ['name' => 'Product A', 'price' => 100.00, 'quantity' => 1],
        ], 'user-123');

        $this->assertEquals('TEST-009', $result['orderId']);
        $this->assertEquals(100.00, $result['total']);
        $this->assertArrayHasKey('validationDecoratorApplied', $result);
        $this->assertArrayHasKey('validatedItemCount', $result);
    }
}
