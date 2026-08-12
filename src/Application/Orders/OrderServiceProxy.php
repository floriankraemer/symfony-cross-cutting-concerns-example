<?php

declare(strict_types=1);

namespace App\Application\Orders;

use App\Application\UserAuthenticationInterface;
use App\Infrastructure\Security\Voter\OrderProcessingVoter;
use Psr\Log\LoggerInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Proxy Pattern Implementation
 *
 * The proxy controls access to the original service and can add
 * cross-cutting concerns like logging, caching, lazy loading, or access control.
 * It implements the same interface and forwards calls to the real subject.
 *
 * This proxy uses Symfony Security for authorization, just like the decorator pattern.
 * Both patterns now share the same authorization infrastructure.
 */
class OrderServiceProxy implements OrderServiceInterface
{
    private ?OrderServiceInterface $realService = null;

    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly UserAuthenticationInterface $userAuthService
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
     *     userId: string
     * }
     */
    public function processOrder(string $orderId, array $items, string $userId): array
    {
        // Authorization check using Symfony Security
        $this->logger->info('[PROXY] Checking authorization via Symfony Security', [
            'userId' => $userId,
            'orderId' => $orderId,
        ]);

        // Authenticate the user programmatically for CLI context
        $this->authenticateUserForCommand($userId);

        // Check authorization using Symfony Security
        if (!$this->authorizationChecker->isGranted(OrderProcessingVoter::PROCESS_ORDER)) {
            $this->logger->error('[PROXY] Access denied for user', [
                'userId' => $userId,
                'orderId' => $orderId,
            ]);

            throw new AccessDeniedException(
                "Access denied: User '{$userId}' is not authorized to process orders."
            );
        }

        $this->logger->info('[PROXY] User authorized', ['userId' => $userId]);

        // Lazy initialization of the real service
        if ($this->realService === null) {
            $this->logger->info('[PROXY] Initializing real OrderService...');
            $this->realService = new OrderService();
        }

        // Pre-processing: logging, validation, access control, etc.
        $this->logger->info('[PROXY] Before processing order', [
            'orderId' => $orderId,
            'itemCount' => count($items),
            'userId' => $userId,
        ]);

        // Validation (cross-cutting concern)
        if (empty($items)) {
            $this->logger->warning('[PROXY] Order validation failed: no items');
            throw new \InvalidArgumentException('Order must contain at least one item');
        }

        try {
            // Forward the call to the real service
            $result = $this->realService->processOrder($orderId, $items, $userId);

            // Post-processing: logging, caching, etc.
            $this->logger->info('[PROXY] Order processed successfully', [
                'orderId' => $orderId,
                'total' => $result['total'],
                'userId' => $userId,
            ]);

            return $result;
        } catch (\Exception $e) {
            $this->logger->error('[PROXY] Order processing failed', [
                'orderId' => $orderId,
                'error' => $e->getMessage(),
                'userId' => $userId,
            ]);
            throw $e;
        }
    }

    /**
     * Authenticate the user for CLI command context
     *
     * In a real web application, the user would already be authenticated via firewall.
     * For CLI commands, we need to authenticate programmatically.
     */
    private function authenticateUserForCommand(string $userId): void
    {
        // Determine roles based on userId (matching security.yaml configuration)
        $roles = match ($userId) {
            'admin' => ['ROLE_USER', 'ROLE_ADMIN', 'ROLE_ORDER_PROCESSOR'],
            'user-123' => ['ROLE_USER', 'ROLE_ORDER_PROCESSOR'],
            default => ['ROLE_USER'], // No ROLE_ORDER_PROCESSOR = will be denied
        };

        $this->userAuthService->authenticateUser($userId, $roles);
    }
}
