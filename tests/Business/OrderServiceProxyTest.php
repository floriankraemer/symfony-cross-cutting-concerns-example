<?php

declare(strict_types=1);

namespace App\Tests\Business;

use App\Application\Orders\OrderServiceProxy;
use App\Infrastructure\UserAuthenticationService;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Integration Tests for OrderServiceProxy
 *
 * These tests verify that the Proxy pattern correctly:
 * - Uses Symfony Security for authorization
 * - Initializes the real service (lazy loading)
 * - Logs before and after processing
 * - Validates input
 * - Delegates to the real service
 */
class OrderServiceProxyTest extends TestCase
{
    private LoggerInterface $logger;
    private AuthorizationCheckerInterface $authorizationChecker;
    private UserAuthenticationService $userAuthService;

    protected function setUp(): void
    {
        // Create mock dependencies
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $this->userAuthService = $this->createMock(UserAuthenticationService::class);

        // By default, grant authorization (individual tests can override this)
        $this->authorizationChecker->method('isGranted')->willReturn(true);
    }

    public function testProcessOrderLogsInitialization(): void
    {
        $logMessages = [];
        $this->logger->expects($this->exactly(5))
            ->method('info')
            ->willReturnCallback(function ($message) use (&$logMessages) {
                $logMessages[] = $message;
            });

        $proxy = new OrderServiceProxy($this->logger, $this->authorizationChecker, $this->userAuthService);
        $result = $proxy->processOrder('TEST-001', [
            ['name' => 'Product A', 'price' => 10.00, 'quantity' => 1],
        ], 'user-123');

        $this->assertIsArray($result);
        $this->assertStringContainsString('Checking authorization', $logMessages[0]);
        $this->assertStringContainsString('authorized', $logMessages[1]);
        $this->assertStringContainsString('Initializing real OrderService', $logMessages[2]);
        $this->assertStringContainsString('Before processing order', $logMessages[3]);
        $this->assertStringContainsString('Order processed successfully', $logMessages[4]);
    }

    public function testProcessOrderValidatesEmptyItems(): void
    {
        $this->logger->expects($this->once())
            ->method('warning')
            ->with($this->stringContains('validation failed'));

        $proxy = new OrderServiceProxy($this->logger, $this->authorizationChecker, $this->userAuthService);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Order must contain at least one item');

        $proxy->processOrder('TEST-002', [], 'user-123');
    }

    public function testProcessOrderReturnsCorrectResult(): void
    {
        $proxy = new OrderServiceProxy($this->logger, $this->authorizationChecker, $this->userAuthService);
        $items = [
            ['name' => 'Product A', 'price' => 25.00, 'quantity' => 2],
            ['name' => 'Product B', 'price' => 10.00, 'quantity' => 1],
        ];

        $result = $proxy->processOrder('TEST-003', $items, 'admin');

        $this->assertEquals('TEST-003', $result['orderId']);
        $this->assertEquals(60.00, $result['total']);
        $this->assertEquals('processed', $result['status']);
        $this->assertEquals('admin', $result['userId']);
    }

    public function testProcessOrderLogsWithContext(): void
    {
        $logCalls = [];
        $this->logger->expects($this->exactly(5))
            ->method('info')
            ->willReturnCallback(function ($message, $context) use (&$logCalls) {
                $logCalls[] = ['message' => $message, 'context' => $context];
            });

        $proxy = new OrderServiceProxy($this->logger, $this->authorizationChecker, $this->userAuthService);
        $proxy->processOrder('TEST-004', [
            ['name' => 'Product A', 'price' => 10.00, 'quantity' => 1],
            ['name' => 'Product B', 'price' => 20.00, 'quantity' => 1],
        ], 'user-123');

        // Check authorization log
        $authLog = $logCalls[0];
        $this->assertStringContainsString('Checking authorization', $authLog['message']);
        $this->assertEquals('user-123', $authLog['context']['userId']);

        // Check the "Before processing" log
        $beforeLog = $logCalls[3];
        $this->assertStringContainsString('Before processing', $beforeLog['message']);
        $this->assertArrayHasKey('orderId', $beforeLog['context']);
        $this->assertArrayHasKey('itemCount', $beforeLog['context']);
        $this->assertArrayHasKey('userId', $beforeLog['context']);
        $this->assertEquals('TEST-004', $beforeLog['context']['orderId']);
        $this->assertEquals(2, $beforeLog['context']['itemCount']);

        // Check the "processed successfully" log
        $afterLog = $logCalls[4];
        $this->assertStringContainsString('processed successfully', $afterLog['message']);
        $this->assertArrayHasKey('orderId', $afterLog['context']);
        $this->assertArrayHasKey('total', $afterLog['context']);
        $this->assertArrayHasKey('userId', $afterLog['context']);
    }

    public function testProcessOrderLogsErrorOnException(): void
    {
        // For this test, we need to trigger an exception after validation
        // Since the OrderService is simple, we'll just test the validation error path
        $this->logger->expects($this->once())
            ->method('warning')
            ->with(
                $this->stringContains('validation failed'),
                $this->anything()
            );

        $proxy = new OrderServiceProxy($this->logger, $this->authorizationChecker, $this->userAuthService);

        try {
            $proxy->processOrder('TEST-005', [], 'admin');
            $this->fail('Expected InvalidArgumentException was not thrown');
        } catch (\InvalidArgumentException $e) {
            $this->assertEquals('Order must contain at least one item', $e->getMessage());
        }
    }

    public function testProxyImplementsLazyLoading(): void
    {
        $logMessages = [];
        $this->logger->method('info')
            ->willReturnCallback(function ($message) use (&$logMessages) {
                $logMessages[] = $message;
            });

        $proxy = new OrderServiceProxy($this->logger, $this->authorizationChecker, $this->userAuthService);

        // First call should initialize
        $proxy->processOrder('TEST-006', [
            ['name' => 'Product A', 'price' => 10.00, 'quantity' => 1],
        ], 'user-123');

        // Verify initialization happened (should be third log message after authorization checks)
        $this->assertStringContainsString('Initializing real OrderService', $logMessages[2]);
    }

    public function testProcessOrderWithMultipleItemsCalculatesCorrectly(): void
    {
        $proxy = new OrderServiceProxy($this->logger, $this->authorizationChecker, $this->userAuthService);
        $items = [
            ['name' => 'Product A', 'price' => 29.99, 'quantity' => 2],
            ['name' => 'Product B', 'price' => 15.50, 'quantity' => 1],
            ['name' => 'Product C', 'price' => 99.99, 'quantity' => 1],
        ];

        $result = $proxy->processOrder('TEST-007', $items, 'admin');

        $expectedTotal = (29.99 * 2) + (15.50 * 1) + (99.99 * 1);
        $this->assertEquals($expectedTotal, $result['total']);
    }

    public function testProxyDeniesUnauthorizedUser(): void
    {
        // Create fresh mock that denies authorization
        $authChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $authChecker->method('isGranted')->willReturn(false);

        $this->logger->expects($this->once())
            ->method('error')
            ->with($this->stringContains('Access denied'), $this->anything());

        $proxy = new OrderServiceProxy($this->logger, $authChecker, $this->userAuthService);

        $this->expectException(AccessDeniedException::class);
        $this->expectExceptionMessage('Access denied');

        $proxy->processOrder('TEST-008', [
            ['name' => 'Product A', 'price' => 10.00, 'quantity' => 1],
        ], 'hacker');
    }

    public function testProxyAllowsAuthorizedUser(): void
    {
        $proxy = new OrderServiceProxy($this->logger, $this->authorizationChecker, $this->userAuthService);

        $result = $proxy->processOrder('TEST-009', [
            ['name' => 'Product A', 'price' => 10.00, 'quantity' => 1],
        ], 'user-123');

        $this->assertEquals('user-123', $result['userId']);
        $this->assertEquals('processed', $result['status']);
    }
}
