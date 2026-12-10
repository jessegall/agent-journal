<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Http\Pages\Resolvers\AuthenticatedUserResolver;
use App\Deprecated\Support\Resolver\Attributes\Resolver;

/**
 * A class given the signed-in user's resolver by the container.
 */
final readonly class SignedInUserGreeting
{
    public function __construct(#[Resolver] private AuthenticatedUserResolver $signedIn) {}

    public function name(): string
    {
        return $this->signedIn->resolve()->map(self::nameOf(...))->getOrElse('guest');
    }

    private static function nameOf(User $user): string
    {
        return $user->name;
    }
}
