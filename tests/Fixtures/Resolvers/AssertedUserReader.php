<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Access\Models\User;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\Assert;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\IdScope;

// ----------[ Scopes ]----------

#[Scoped(User::class, [new IdScope('userId')])]

// ----------[ Checks ]----------

#[Assert(User::class)]

/**
 * A class that must find the user its entry picks before it runs.
 */
final readonly class AssertedUserReader
{
    /**
     * @param  UserResolver<User>  $user
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private UserResolver $user,

    ) {}

    public function name(): string
    {
        return $this->user->resolve()->name;
    }
}
