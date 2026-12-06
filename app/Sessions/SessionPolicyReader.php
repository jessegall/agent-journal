<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Resolvers\Sessions\SessionPolicyResolver;
use App\Sessions\Contracts\SessionPolicyReader as SessionPolicyReaderContract;
use App\Sessions\Dtos\StartPolicy;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Reads a session's policy from the row its start froze.
 */
final readonly class SessionPolicyReader implements SessionPolicyReaderContract
{
    public function __construct(#[Resolver]
        private SessionPolicyResolver $sessionPolicyResolver) {}

    public function policyFor(string $sessionId): StartPolicy
    {
        return $this->sessionPolicyResolver->forSession($sessionId)->one()->resolve()->policy;
    }

    public function isFrozenFor(string $sessionId): bool
    {
        return $this->sessionPolicyResolver->isFrozenFor($sessionId)->resolve();
    }
}
