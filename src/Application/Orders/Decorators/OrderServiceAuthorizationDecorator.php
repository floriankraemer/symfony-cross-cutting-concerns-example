<?php

declare(strict_types=1);

namespace App\Application\Orders\Decorators;

use App\Application\Orders\OrderServiceInterface;
use App\Application\UserAuthenticationInterface;
use App\Infrastructure\Security\Voter\OrderProcessingVoter;
use Psr\Log\LoggerInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Authorization Decorator Pattern Implementation
 *
 * This decorator adds authorization checks to the order processing service.
 * It validates that the user has permission to process orders before delegating
 * to the inner service. This is a perfect example of separating cross-cutting
 * concerns (security) from business logic.
 *
 * Uses Symfony Security for authorization via AuthorizationCheckerInterface and Voters.
 */
class OrderServiceAuthorizationDecorator implements OrderServiceInterface
{
    public function __construct(
        private readonly OrderServiceInterface $innerService,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly UserAuthenticationInterface $userAuthService,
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
     *     authorizationDecoratorApplied: true
     * }
     */
    public function processOrder(string $orderId, array $items, string $userId): array
    {
        $this->logger->info('[AUTHORIZATION] Checking authorization for user', [
            'userId' => $userId,
            'orderId' => $orderId,
        ]);

        // Authenticate the user programmatically for CLI context
        $this->authenticateUserForCommand($userId);

        // Check if user is authorized using Symfony Security
        if (!$this->authorizationChecker->isGranted(OrderProcessingVoter::PROCESS_ORDER)) {
            $this->logger->error('[AUTHORIZATION] Access denied for user', [
                'userId' => $userId,
                'orderId' => $orderId,
            ]);

            throw new AccessDeniedException(
                "Access denied: User '{$userId}' is not authorized to process orders."
            );
        }

        $this->logger->info('[AUTHORIZATION] User authorized successfully', [
            'userId' => $userId,
            'orderId' => $orderId,
        ]);

        // User is authorized, delegate to the inner service
        $result = $this->innerService->processOrder($orderId, $items, $userId);

        // Mark that authorization was applied
        $result['authorizationDecoratorApplied'] = true;

        return $result;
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
