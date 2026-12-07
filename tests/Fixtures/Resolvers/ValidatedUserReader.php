<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Access\Models\User;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Attributes\Validate;
use App\Support\Resolver\Scopes\IdScope;

// ----------[ Scopes ]----------

#[Scoped(User::class, [new IdScope('userId')])]

// ----------[ Validation ]----------

#[Validate(User::class)]

/**
 * A class that runs only when the user its entry picks is there.
 */
final readonly class ValidatedUserReader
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
