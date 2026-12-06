<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Access\Models\User;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\OptionResolver;

/**
 * A class given the signed-in user's resolver by the container.
 */
final readonly class SignedInUserGreeting
{
    /**
     * @param  UserResolver<mixed>&OptionResolver<User>  $signedIn
     */
    public function __construct(#[Resolver(isCurrent: true)] private UserResolver&OptionResolver $signedIn) {}

    public function name(): string
    {
        return $this->signedIn->resolve()->map(self::nameOf(...))->getOrElse('guest');
    }

    private static function nameOf(User $user): string
    {
        return $user->name;
    }
}
