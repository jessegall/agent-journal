<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Access\Models\User;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * A class given the resolver of the user the route names under {user}.
 */
final readonly class UserOfRoute
{
    /**
     * @param  UserResolver<User>  $user
     */
    public function __construct(#[ResolvesAs(ModelResolver::ONE)] #[Resolver] private UserResolver $user) {}

    public function name(): string
    {
        return $this->user->resolve()->name;
    }
}
