<?php

declare(strict_types=1);

namespace App\Infrastructure\Security\Voter;

use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Voter for Order Processing Authorization
 *
 * This voter determines if a user can process orders.
 * Users with ROLE_ORDER_PROCESSOR can process orders.
 *
 * @extends Voter<string, mixed>
 */
class OrderProcessingVoter extends Voter
{
    public const PROCESS_ORDER = 'PROCESS_ORDER';

    protected function supports(string $attribute, mixed $subject): bool
    {
        // This voter only votes on PROCESS_ORDER attribute
        return $attribute === self::PROCESS_ORDER;
    }

    protected function voteOnAttribute(
        string $attribute,
        mixed $subject,
        TokenInterface $token,
        ?Vote $vote = null
    ): bool {
        $user = $token->getUser();

        // If the user is not authenticated, deny access
        if (!$user instanceof UserInterface) {
            return false;
        }

        // Check if user has ROLE_ORDER_PROCESSOR role
        return in_array('ROLE_ORDER_PROCESSOR', $user->getRoles(), true);
    }
}
