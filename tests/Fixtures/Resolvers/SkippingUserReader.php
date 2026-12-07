<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Access\Models\User;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Attributes\SkipWhenMissing;
use App\Support\Resolver\Scopes\IdScope;

// ----------[ Scopes ]----------

#[Scoped(User::class, [new IdScope('userId')])]

/**
 * A class that is not run when the user its entry picks is missing.
 */
final readonly class SkippingUserReader
{
    /**
     * @param  UserResolver<User>  $user
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[SkipWhenMissing]
        private UserResolver $user,

    ) {}

    public function name(): string
    {
        return $this->user->resolve()->name;
    }
}
