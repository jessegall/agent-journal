<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Contracts\SessionPolicyReader as SessionPolicyReaderContract;
use App\Sessions\Dtos\StartPolicy;

/**
 * Reads a session's policy from the row its start froze.
 */
final readonly class SessionPolicyReader implements SessionPolicyReaderContract
{
    public function __construct(

        // ----------[ Resolvers ]----------

    ) {}

    public function policyFor(string $sessionId): StartPolicy
    {
        $session = AgentSessionResolver::one($sessionId)->resolve();
        $session->assertPolicyFrozen();

        return $session->policy->policy;
    }

    public function isFrozenFor(string $sessionId): bool
    {
        return AgentSessionResolver::one($sessionId)->resolve()->hasFrozenPolicy();
    }
}
