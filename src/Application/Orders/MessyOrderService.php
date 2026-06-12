<?php

declare(strict_types=1);

namespace App\Application\Orders;

use App\Application\UserAuthenticationInterface;
use App\Infrastructure\Security\Voter\OrderProcessingVoter;
use Psr\Log\LoggerInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * MESSY ORDER SERVICE - NEGATIVE EXAMPLE
 *
 * This service demonstrates what happens when you mix business logic with
 * cross-cutting concerns (logging, validation, authorization, performance monitoring).
 *
 * PROBLEMS WITH THIS APPROACH:
 * 1. Single Responsibility Principle Violation: This class does too many things
 * 2. Hard to Test: You need to mock multiple dependencies for each test
 * 3. Hard to Maintain: Changes to logging affect business logic and vice versa
 * 4. Code Duplication: If you have other services, you'll duplicate this code
 * 5. Tight Coupling: Business logic is tightly coupled to infrastructure concerns
 * 6. Hard to Reuse: You can't easily reuse just the business logic without the cross-cutting concerns
 * 7. Violation of Open/Closed Principle: Adding new cross-cutting concerns requires modifying this class
 *
 * This is why we use Decorator and Proxy patterns - to separate concerns!
 */
class MessyOrderService implements OrderServiceInterface
{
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
     *     userId: string,
     *     executionTime: float,
     *     messyServiceUsed: true
     * }
     */
    public function processOrder(string $orderId, array $items, string $userId): array
    {
        // ===== AUTHORIZATION LOGIC (from Proxy) - FIRST: Security First =====
        $this->logger->info('[MESSY] Checking authorization via Symfony Security', [
            'userId' => $userId,
            'orderId' => $orderId,
        ]);

        // Authenticate the user programmatically for CLI context
        $this->authenticateUserForCommand($userId);

        // Check authorization using Symfony Security
        if (!$this->authorizationChecker->isGranted(OrderProcessingVoter::PROCESS_ORDER)) {
            $this->logger->error('[MESSY] Access denied for user', [
                'userId' => $userId,
                'orderId' => $orderId,
            ]);

            throw new AccessDeniedException(
                "Access denied: User '{$userId}' is not authorized to process orders."
            );
        }

        $this->logger->info('[MESSY] User authorized', ['userId' => $userId]);

        // ===== LOGGING AND PERFORMANCE MONITORING (from Decorator) =====
        $this->logger->info('[MESSY] Starting order processing', [
            'orderId' => $orderId,
            'itemCount' => count($items),
            'userId' => $userId,
        ]);

        $startTime = microtime(true);

        // ===== VALIDATION LOGIC (from OrderInputValidationDecorator) - SECOND: After Authorization =====
        // Validate order ID
        if (empty($orderId)) {
            $this->logger->warning('[MESSY] Invalid order ID', [
                'orderId' => $orderId,
            ]);
            throw new \InvalidArgumentException('Order ID must be a non-empty string');
        }

        // Validate user ID
        if (empty($userId)) {
            $this->logger->warning('[MESSY] Invalid user ID', [
                'userId' => $userId,
            ]);
            throw new \InvalidArgumentException('User ID must be a non-empty string');
        }

        // Validate items array
        if (empty($items)) {
            $this->logger->warning('[MESSY] Invalid items array', [
                'items' => $items,
            ]);
            throw new \InvalidArgumentException('Items must be a non-empty array');
        }

        // Validate each item structure
        foreach ($items as $index => $item) {
            if (!is_array($item)) {
                $this->logger->warning('[MESSY] Item is not an array', [
                    'itemIndex' => $index,
                    'item' => $item,
                ]);
                throw new \InvalidArgumentException("Item at index {$index} must be an array");
            }

            if (!isset($item['price']) || !is_numeric($item['price'])) {
                $this->logger->warning('[MESSY] Invalid price in item', [
                    'itemIndex' => $index,
                    'price' => $item['price'] ?? 'missing',
                ]);
                throw new \InvalidArgumentException("Item at index {$index} must have a valid numeric price");
            }

            if (!isset($item['quantity']) || !is_numeric($item['quantity'])) {
                $this->logger->warning('[MESSY] Invalid quantity in item', [
                    'itemIndex' => $index,
                    'quantity' => $item['quantity'] ?? 'missing',
                ]);
                throw new \InvalidArgumentException("Item at index {$index} must have a valid numeric quantity");
            }

            // Additional business validation
            if ($item['price'] < 0) {
                $this->logger->warning('[MESSY] Negative price not allowed', [
                    'itemIndex' => $index,
                    'price' => $item['price'],
                ]);
                throw new \InvalidArgumentException("Item at index {$index} cannot have a negative price");
            }

            if ($item['quantity'] <= 0) {
                $this->logger->warning('[MESSY] Invalid quantity (must be positive)', [
                    'itemIndex' => $index,
                    'quantity' => $item['quantity'],
                ]);
                throw new \InvalidArgumentException("Item at index {$index} must have a positive quantity");
            }
        }

        try {
            // ===== ACTUAL BUSINESS LOGIC (from original OrderService) =====
            // Simulate order processing
            $total = 0;
            foreach ($items as $item) {
                $total += $item['price'] * $item['quantity'];
            }

            $result = [
                'orderId' => $orderId,
                'items' => $items,
                'total' => $total,
                'status' => 'processed',
                'timestamp' => date('Y-m-d H:i:s'),
                'userId' => $userId,
            ];

            // ===== POST-PROCESSING LOGGING AND PERFORMANCE MONITORING =====
            $executionTime = microtime(true) - $startTime;
            $this->logger->info('[MESSY] Order processing completed', [
                'orderId' => $orderId,
                'total' => $result['total'],
                'executionTime' => round($executionTime * 1000, 2) . 'ms',
                'userId' => $userId,
            ]);

            // Enhance the result with additional data
            $result['executionTime'] = $executionTime;
            $result['messyServiceUsed'] = true; // Flag to show this messy service was used

            return $result;
        } catch (\Exception $e) {
            // ===== ERROR HANDLING AND LOGGING =====
            $executionTime = microtime(true) - $startTime;
            $this->logger->error('[MESSY] Order processing failed', [
                'orderId' => $orderId,
                'error' => $e->getMessage(),
                'executionTime' => round($executionTime * 1000, 2) . 'ms',
                'userId' => $userId,
            ]);
            throw $e;
        }
    }

    /**
     * Authenticate the user for CLI command context
     *
     * This method is duplicated from the Proxy - imagine having this in every service!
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
