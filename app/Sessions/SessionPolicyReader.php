<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Contracts\SessionPolicyReader as SessionPolicyReaderContract;
use App\Sessions\Dtos\StartPolicy;
use App\Support\Resolver\Attributes\Resolver;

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
        return AgentSessionResolver::one($sessionId)->resolve()->frozenPolicy()->policy;
    }

    public function isFrozenFor(string $sessionId): bool
    {
        return AgentSessionResolver::one($sessionId)->resolve()->hasFrozenPolicy();
    }
}
