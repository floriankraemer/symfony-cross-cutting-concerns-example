<?php

declare(strict_types=1);

namespace App\Application;

/**
 * User Authentication Interface
 *
 * Defines the contract for user authentication services.
 * This interface follows the Dependency Inversion Principle by providing
 * an abstraction for user authentication operations.
 */
interface UserAuthenticationInterface
{
    /**
     * Authenticate a user by their userId
     *
     * @param string $userId The user identifier (e.g., 'user-123', 'admin')
     * @param array<int, string> $roles The roles to assign to this user
     */
    public function authenticateUser(
        string $userId,
        array $roles = ['ROLE_USER', 'ROLE_ORDER_PROCESSOR']
    ): void;

    /**
     * Get the current authenticated user ID
     *
     * @return string|null The current user ID or null if not authenticated
     */
    public function getCurrentUserId(): ?string;
}
