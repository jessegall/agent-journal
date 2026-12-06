<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Access\Models\User;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Contracts\RecordResolver;

/**
 * A class given the resolver of the user the route names under {user}.
 */
final readonly class UserOfRoute
{
    /**
     * @param  UserResolver<mixed>&RecordResolver<User>  $user
     */
    public function __construct(#[Resolver] private UserResolver&RecordResolver $user) {}

    public function name(): string
    {
        return $this->user->resolve()->name;
    }
}
