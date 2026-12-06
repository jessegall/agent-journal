<?php

declare(strict_types=1);

namespace App\Http\Pages\Resolvers;

use App\Access\Models\User;
use App\Http\Actors\CurrentUser;
use App\Http\Pages\PageDataResolver;
use App\Resolvers\Access\AuthenticatedUserResolver;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\Option;

/**
 * @extends PageDataResolver<Option<CurrentUser>>
 */
#[Scoped]
final class UserResolver extends PageDataResolver
{
    protected function resolveValue(): Option
    {
        return new AuthenticatedUserResolver()->resolve()->map(self::currentUserOf(...));
    }

    private static function currentUserOf(User $user): CurrentUser
    {
        return new CurrentUser($user->id, $user->name);
    }
}
