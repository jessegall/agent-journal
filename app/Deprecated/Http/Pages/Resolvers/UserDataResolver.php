<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Resolvers;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Http\Actors\CurrentUser;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Support\Resolver\Attributes\Resolver;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\Option;
use App\Deprecated\Http\Pages\Resolvers\AuthenticatedUserResolver;

/**
 * @extends PageDataResolver<Option<CurrentUser>>
 */
#[Scoped]
final class UserDataResolver extends PageDataResolver
{
    public function __construct(#[Resolver]
        private readonly AuthenticatedUserResolver $authenticatedUserResolver) {}

    protected function resolveValue(): Option
    {
        return $this->authenticatedUserResolver->resolve()->map(self::currentUserOf(...));
    }

    private static function currentUserOf(User $user): CurrentUser
    {
        return new CurrentUser($user->id, $user->name);
    }
}
