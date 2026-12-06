<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Agents\Models\Agent;
use App\Support\Resolver\Exceptions\ScopeSubjectRefused;
use App\Support\Resolver\ResolverContext;

/**
 * The records of the signed-in actor, which must be an agent; a signed-in user is refused.
 */
final readonly class AuthenticatedAgent extends AuthenticatedActor
{
    public function resolve(ResolverContext $context): Agent
    {
        $actor = parent::resolve($context);

        if (! $actor instanceof Agent) {
            throw ScopeSubjectRefused::expected(Agent::class);
        }

        return $actor;
    }
}
