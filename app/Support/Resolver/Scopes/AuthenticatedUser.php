<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Access\Models\User;
use App\Support\Resolver\Exceptions\ScopeSubjectRefused;
use App\Support\Resolver\ResolverContext;

/**
 * The records of the signed-in actor, which must be a user; a signed-in agent is refused.
 */
final readonly class AuthenticatedUser extends AuthenticatedActor
{
    public function resolve(ResolverContext $context): User
    {
        $actor = parent::resolve($context);

        if (! $actor instanceof User) {
            throw ScopeSubjectRefused::expected(User::class);
        }

        return $actor;
    }
}
