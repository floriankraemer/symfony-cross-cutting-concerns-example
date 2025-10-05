<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Application\UserAuthenticationInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;

/**
 * User Authentication Service
 *
 * Helper service to authenticate users programmatically for CLI commands.
 * Since CLI commands don't have HTTP authentication, we need to manually
 * set the security token with the user context.
 */
class UserAuthenticationService implements UserAuthenticationInterface
{
    public function __construct(
        private readonly TokenStorageInterface $tokenStorage
    ) {
    }

    /**
     * Authenticate a user by their userId
     *
     * @param string $userId The user identifier (e.g., 'user-123', 'admin')
     * @param array<int, string> $roles The roles to assign to this user
     */
    public function authenticateUser(string $userId, array $roles = ['ROLE_USER', 'ROLE_ORDER_PROCESSOR']): void
    {
        // Create an in-memory user with the given userId and roles
        $user = new InMemoryUser($userId, null, $roles);

        // Create a security token
        $token = new UsernamePasswordToken($user, 'main', $roles);

        // Store the token in the token storage
        $this->tokenStorage->setToken($token);
    }

    /**
     * Get the current authenticated user ID
     */
    public function getCurrentUserId(): ?string
    {
        $token = $this->tokenStorage->getToken();

        if ($token === null) {
            return null;
        }

        $user = $token->getUser();

        if (!$user instanceof InMemoryUser) {
            return null;
        }

        return $user->getUserIdentifier();
    }
}
