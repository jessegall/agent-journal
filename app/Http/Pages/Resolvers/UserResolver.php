<?php

declare(strict_types=1);

namespace App\Http\Pages\Resolvers;

use App\Access\Models\User;
use App\Http\Actors\CurrentUser;
use App\Http\Pages\PageDataResolver;
use App\Resolvers\Access\AuthenticatedUserResolver;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\Option;

/**
 * @extends PageDataResolver<Option<CurrentUser>>
 */
#[Scoped]
final class UserResolver extends PageDataResolver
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
