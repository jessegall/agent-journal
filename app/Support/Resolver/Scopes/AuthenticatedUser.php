<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Access\Models\User;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Exceptions\ScopeTargetRefused;
use App\Support\Resolver\ResolverContext;

/**
 * The records of the signed-in actor, which must be a user; a signed-in agent is refused.
 */
final readonly class AuthenticatedUser extends AuthenticatedActor
{
    public function resolve(ResolverContext $context): User
    {
        $actor = parent::resolve($context);

        $type = Reflector::of(User::class);
        $signedIn = $type->asInstance($actor);

        if ($signedIn->isEmpty()) {
            throw ScopeTargetRefused::expected(User::class);
        }

        return $signedIn->get();
    }
}
