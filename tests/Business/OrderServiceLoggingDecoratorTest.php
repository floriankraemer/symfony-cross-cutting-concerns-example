<?php

declare(strict_types=1);

namespace App\Tests\Business;

use App\Application\Orders\Decorators\OrderServiceLoggingDecorator;
use App\Application\Orders\OrderService;
use App\Application\Orders\OrderServiceInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Integration Tests for OrderServiceLoggingDecorator
 *
 * These tests verify that the Logging Decorator pattern correctly:
 * - Wraps the inner service
 * - Logs start and completion
 * - Measures performance
 * - Enhances the result
 * - Logs errors when inner service fails
 *
 * Note: Input validation is now handled by OrderInputValidationDecorator,
 * not by this logging decorator.
 */
class OrderServiceLoggingDecoratorTest extends TestCase
{
    private LoggerInterface $logger;
    private OrderServiceInterface $innerService;

    protected function setUp(): void
    {
        $this->logger = $this->createStub(LoggerInterface::class);
        $this->innerService = new OrderService();
    }

    public function testProcessOrderLogsStartAndCompletion(): void
    {
        $logMessages = [];
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->exactly(2))
            ->method('info')
            ->willReturnCallback(function ($message) use (&$logMessages) {
                $logMessages[] = $message;
            });

        $decorator = new OrderServiceLoggingDecorator($this->innerService, $logger);
        $decorator->processOrder('TEST-001', [
            ['name' => 'Product A', 'price' => 10.00, 'quantity' => 1],
        ], 'user-123');

        $this->assertStringContainsString('Starting order processing', $logMessages[0]);
        $this->assertStringContainsString('Order processing completed', $logMessages[1]);
    }

    public function testProcessOrderWithEmptyItems(): void
    {
        // The logging decorator no longer handles validation - it delegates to inner service
        // Validation should be handled by OrderInputValidationDecorator in the chain
        $decorator = new OrderServiceLoggingDecorator($this->innerService, $this->logger);

        // This will now pass through to the inner service (OrderService) which will process empty items
        $result = $decorator->processOrder('TEST-002', [], 'user-123');

        $this->assertArrayHasKey('orderId', $result);
        $this->assertEquals('TEST-002', $result['orderId']);
        $this->assertEquals(0, $result['total']); // Empty items = 0 total
    }

    public function testProcessOrderWithInvalidItemStructure(): void
    {
        // The logging decorator no longer handles validation - it delegates to inner service
        // Validation should be handled by OrderInputValidationDecorator in the chain
        $decorator = new OrderServiceLoggingDecorator($this->innerService, $this->logger);

        // This will now pass through to the inner service (OrderService) which will try to process invalid items
        // The OrderService will generate warnings but won't throw exceptions
        $result = $decorator->processOrder('TEST-003', [
            ['name' => 'Product A'], // Missing price and quantity
        ], 'user-123');

        $this->assertArrayHasKey('orderId', $result);
        $this->assertEquals('TEST-003', $result['orderId']);
        // The OrderService will calculate total as 0 for missing price/quantity
        $this->assertEquals(0, $result['total']);
    }

    public function testProcessOrderReturnsEnhancedResult(): void
    {
        $decorator = new OrderServiceLoggingDecorator($this->innerService, $this->logger);
        $result = $decorator->processOrder('TEST-004', [
            ['name' => 'Product A', 'price' => 10.00, 'quantity' => 1],
        ], 'user-123');

        // Check original fields
        $this->assertArrayHasKey('orderId', $result);
        $this->assertArrayHasKey('total', $result);
        $this->assertArrayHasKey('status', $result);
        $this->assertArrayHasKey('userId', $result);
        $this->assertEquals('user-123', $result['userId']);

        // Check enhanced fields added by decorator
        $this->assertArrayHasKey('executionTime', $result);
        $this->assertArrayHasKey('loggingDecoratorApplied', $result);
        $this->assertTrue($result['loggingDecoratorApplied']);
        $this->assertIsFloat($result['executionTime']);
    }

    public function testProcessOrderMeasuresExecutionTime(): void
    {
        $decorator = new OrderServiceLoggingDecorator($this->innerService, $this->logger);
        $result = $decorator->processOrder('TEST-005', [
            ['name' => 'Product A', 'price' => 10.00, 'quantity' => 1],
        ], 'admin');

        $this->assertGreaterThanOrEqual(0, $result['executionTime']);
        $this->assertLessThan(1, $result['executionTime']); // Should be less than 1 second
    }

    public function testProcessOrderLogsWithContext(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->exactly(2))
            ->method('info')
            ->willReturnCallback(function ($message, $context) {
                if (str_contains($message, 'Starting')) {
                    $this->assertArrayHasKey('orderId', $context);
                    $this->assertArrayHasKey('itemCount', $context);
                    $this->assertArrayHasKey('userId', $context);
                    $this->assertEquals('TEST-006', $context['orderId']);
                    $this->assertEquals(2, $context['itemCount']);
                    $this->assertEquals('user-123', $context['userId']);
                } elseif (str_contains($message, 'completed')) {
                    $this->assertArrayHasKey('orderId', $context);
                    $this->assertArrayHasKey('total', $context);
                    $this->assertArrayHasKey('executionTime', $context);
                    $this->assertArrayHasKey('userId', $context);
                }
            });

        $decorator = new OrderServiceLoggingDecorator($this->innerService, $logger);
        $decorator->processOrder('TEST-006', [
            ['name' => 'Product A', 'price' => 10.00, 'quantity' => 1],
            ['name' => 'Product B', 'price' => 20.00, 'quantity' => 1],
        ], 'user-123');
    }

    public function testProcessOrderDelegatesToInnerService(): void
    {
        $decorator = new OrderServiceLoggingDecorator($this->innerService, $this->logger);
        $items = [
            ['name' => 'Product A', 'price' => 25.00, 'quantity' => 2],
            ['name' => 'Product B', 'price' => 10.00, 'quantity' => 3],
        ];

        $result = $decorator->processOrder('TEST-007', $items, 'admin');

        // Verify that the inner service logic was executed
        $expectedTotal = (25.00 * 2) + (10.00 * 3);
        $this->assertEquals($expectedTotal, $result['total']);
        $this->assertEquals('TEST-007', $result['orderId']);
        $this->assertEquals('processed', $result['status']);
        $this->assertEquals('admin', $result['userId']);
    }

    public function testProcessOrderLogsErrorOnFailure(): void
    {
        // Create a mock inner service that throws an exception
        $mockInnerService = $this->createMock(OrderServiceInterface::class);
        $mockInnerService->expects($this->once())
            ->method('processOrder')
            ->willThrowException(new \InvalidArgumentException('Test exception'));

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('error')
            ->with(
                $this->stringContains('Order processing failed'),
                $this->callback(function ($context) {
                    return $context['error'] === 'Test exception' &&
                           $context['orderId'] === 'TEST-008' &&
                           $context['userId'] === 'user-123';
                })
            );

        $decorator = new OrderServiceLoggingDecorator($mockInnerService, $logger);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Test exception');

        $decorator->processOrder('TEST-008', [
            ['name' => 'Product A', 'price' => 10.00, 'quantity' => 1],
        ], 'user-123');
    }

    public function testProcessOrderWithMockedInnerService(): void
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
                'timestamp' => '2025-10-04 12:00:00',
                'userId' => 'user-123',
            ]);

        $decorator = new OrderServiceLoggingDecorator($mockInnerService, $this->logger);
        $result = $decorator->processOrder('TEST-009', [
            ['name' => 'Product A', 'price' => 100.00, 'quantity' => 1],
        ], 'user-123');

        $this->assertEquals('TEST-009', $result['orderId']);
        $this->assertEquals(100.00, $result['total']);
        $this->assertEquals('user-123', $result['userId']);
        $this->assertArrayHasKey('executionTime', $result);
        $this->assertArrayHasKey('loggingDecoratorApplied', $result);
    }

    public function testProcessOrderWithMultipleItems(): void
    {
        $decorator = new OrderServiceLoggingDecorator($this->innerService, $this->logger);
        $items = [
            ['name' => 'Product A', 'price' => 29.99, 'quantity' => 2],
            ['name' => 'Product B', 'price' => 15.50, 'quantity' => 1],
            ['name' => 'Product C', 'price' => 99.99, 'quantity' => 1],
        ];

        $result = $decorator->processOrder('TEST-010', $items, 'admin');

        $expectedTotal = (29.99 * 2) + (15.50 * 1) + (99.99 * 1);
        $this->assertEquals($expectedTotal, $result['total']);
        $this->assertTrue($result['loggingDecoratorApplied']);
    }
}
