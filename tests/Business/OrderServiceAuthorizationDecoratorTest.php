<?php

declare(strict_types=1);

namespace App\Tests\Business;

use App\Application\Orders\Decorators\OrderServiceAuthorizationDecorator;
use App\Application\Orders\OrderService;
use App\Application\Orders\OrderServiceInterface;
use App\Infrastructure\UserAuthenticationService;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Integration Tests for OrderServiceAuthorizationDecorator
 *
 * These tests verify that the Authorization Decorator correctly:
 * - Uses Symfony Security (AuthorizationCheckerInterface) for authorization
 * - Logs authorization attempts
 * - Allows authorized users
 * - Denies unauthorized users
 * - Delegates to inner service for authorized users
 */
class OrderServiceAuthorizationDecoratorTest extends TestCase
{
    private LoggerInterface $logger;
    private AuthorizationCheckerInterface $authorizationChecker;
    private UserAuthenticationService $userAuthService;
    private OrderServiceInterface $innerService;

    protected function setUp(): void
    {
        $this->logger = $this->createStub(LoggerInterface::class);
        $this->authorizationChecker = $this->createStub(AuthorizationCheckerInterface::class);
        $this->userAuthService = $this->createStub(UserAuthenticationService::class);
        $this->innerService = new OrderService();
    }

    public function testProcessOrderAllowsAuthorizedUser(): void
    {
        $authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $authorizationChecker->expects($this->once())
            ->method('isGranted')
            ->with('PROCESS_ORDER')
            ->willReturn(true);

        $logCalls = [];
        $this->logger->method('info')
            ->willReturnCallback(function ($message, $context) use (&$logCalls) {
                $logCalls[] = $message;
            });

        $decorator = new OrderServiceAuthorizationDecorator(
            $this->innerService,
            $authorizationChecker,
            $this->userAuthService,
            $this->logger
        );

        $result = $decorator->processOrder('TEST-001', [
            ['name' => 'Product A', 'price' => 10.00, 'quantity' => 1],
        ], 'user-123');

        $this->assertArrayHasKey('orderId', $result);
        $this->assertArrayHasKey('authorizationDecoratorApplied', $result);
        $this->assertTrue($result['authorizationDecoratorApplied']);
        $this->assertEquals('user-123', $result['userId']);
        $this->assertStringContainsString('Checking authorization', $logCalls[0]);
        $this->assertStringContainsString('authorized successfully', $logCalls[1]);
    }

    public function testProcessOrderAllowsAdminUser(): void
    {
        $authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $authorizationChecker->expects($this->once())
            ->method('isGranted')
            ->with('PROCESS_ORDER')
            ->willReturn(true);

        $decorator = new OrderServiceAuthorizationDecorator(
            $this->innerService,
            $authorizationChecker,
            $this->userAuthService,
            $this->logger
        );

        $result = $decorator->processOrder('TEST-002', [
            ['name' => 'Product A', 'price' => 10.00, 'quantity' => 1],
        ], 'admin');

        $this->assertEquals('admin', $result['userId']);
        $this->assertTrue($result['authorizationDecoratorApplied']);
    }

    public function testProcessOrderDeniesUnauthorizedUser(): void
    {
        $authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $authorizationChecker->expects($this->once())
            ->method('isGranted')
            ->with('PROCESS_ORDER')
            ->willReturn(false);

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('error')
            ->with(
                $this->stringContains('Access denied'),
                $this->callback(function ($context) {
                    return $context['userId'] === 'hacker';
                })
            );

        $decorator = new OrderServiceAuthorizationDecorator(
            $this->innerService,
            $authorizationChecker,
            $this->userAuthService,
            $logger
        );

        $this->expectException(AccessDeniedException::class);
        $this->expectExceptionMessage('Access denied');
        $this->expectExceptionMessage('hacker');

        $decorator->processOrder('TEST-003', [
            ['name' => 'Product A', 'price' => 10.00, 'quantity' => 1],
        ], 'hacker');
    }

    public function testProcessOrderLogsAuthorizationAttempt(): void
    {
        $this->authorizationChecker->method('isGranted')
            ->willReturn(true);

        $logCalls = [];
        $this->logger->method('info')
            ->willReturnCallback(function ($message, $context) use (&$logCalls) {
                $logCalls[] = ['message' => $message, 'context' => $context];
            });

        $decorator = new OrderServiceAuthorizationDecorator(
            $this->innerService,
            $this->authorizationChecker,
            $this->userAuthService,
            $this->logger
        );

        $decorator->processOrder('TEST-004', [
            ['name' => 'Product A', 'price' => 10.00, 'quantity' => 1],
        ], 'user-123');

        $this->assertCount(2, $logCalls);
        $this->assertStringContainsString('Checking authorization', $logCalls[0]['message']);
        $this->assertEquals('user-123', $logCalls[0]['context']['userId']);
        $this->assertEquals('TEST-004', $logCalls[0]['context']['orderId']);
    }

    public function testProcessOrderDelegatesToInnerService(): void
    {
        $this->authorizationChecker->method('isGranted')
            ->willReturn(true);

        $decorator = new OrderServiceAuthorizationDecorator(
            $this->innerService,
            $this->authorizationChecker,
            $this->userAuthService,
            $this->logger
        );

        $items = [
            ['name' => 'Product A', 'price' => 25.00, 'quantity' => 2],
            ['name' => 'Product B', 'price' => 10.00, 'quantity' => 3],
        ];

        $result = $decorator->processOrder('TEST-005', $items, 'admin');

        // Verify that the inner service logic was executed
        $expectedTotal = (25.00 * 2) + (10.00 * 3);
        $this->assertEquals($expectedTotal, $result['total']);
        $this->assertEquals('TEST-005', $result['orderId']);
        $this->assertEquals('processed', $result['status']);
    }

    public function testProcessOrderWithMultipleItems(): void
    {
        $this->authorizationChecker->method('isGranted')
            ->willReturn(true);

        $decorator = new OrderServiceAuthorizationDecorator(
            $this->innerService,
            $this->authorizationChecker,
            $this->userAuthService,
            $this->logger
        );

        $items = [
            ['name' => 'Product A', 'price' => 29.99, 'quantity' => 2],
            ['name' => 'Product B', 'price' => 15.50, 'quantity' => 1],
            ['name' => 'Product C', 'price' => 99.99, 'quantity' => 1],
        ];

        $result = $decorator->processOrder('TEST-006', $items, 'user-123');

        $expectedTotal = (29.99 * 2) + (15.50 * 1) + (99.99 * 1);
        $this->assertEquals($expectedTotal, $result['total']);
        $this->assertTrue($result['authorizationDecoratorApplied']);
    }

    public function testProcessOrderWithMockedInnerService(): void
    {
        $this->authorizationChecker->method('isGranted')
            ->willReturn(true);

        $mockInnerService = $this->createMock(OrderServiceInterface::class);
        $mockInnerService->expects($this->once())
            ->method('processOrder')
            ->with('TEST-007', $this->anything(), 'admin')
            ->willReturn([
                'orderId' => 'TEST-007',
                'items' => [],
                'total' => 150.00,
                'status' => 'processed',
                'timestamp' => '2025-10-04 12:00:00',
                'userId' => 'admin',
            ]);

        $decorator = new OrderServiceAuthorizationDecorator(
            $mockInnerService,
            $this->authorizationChecker,
            $this->userAuthService,
            $this->logger
        );

        $result = $decorator->processOrder('TEST-007', [
            ['name' => 'Product A', 'price' => 150.00, 'quantity' => 1],
        ], 'admin');

        $this->assertEquals('TEST-007', $result['orderId']);
        $this->assertEquals(150.00, $result['total']);
        $this->assertArrayHasKey('authorizationDecoratorApplied', $result);
    }

    public function testUnauthorizedUserDifferentFromAllowedList(): void
    {
        $authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $authorizationChecker->expects($this->once())
            ->method('isGranted')
            ->with('PROCESS_ORDER')
            ->willReturn(false);

        $decorator = new OrderServiceAuthorizationDecorator(
            $this->innerService,
            $authorizationChecker,
            $this->userAuthService,
            $this->logger
        );

        $this->expectException(AccessDeniedException::class);
        $this->expectExceptionMessage('user-456');

        $decorator->processOrder('TEST-008', [
            ['name' => 'Product A', 'price' => 10.00, 'quantity' => 1],
        ], 'user-456');
    }
}
