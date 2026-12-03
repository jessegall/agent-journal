<?php

declare(strict_types=1);

namespace App\Actors\Resolvers;

use App\Access\Models\User;
use App\Actors\Contracts\CurrentUserSource as CurrentUserResolverContract;
use App\Actors\CurrentUser;
use App\Http\Pages\Resolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Auth\Guard;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * @extends Resolver<Option<CurrentUser>>
 */
#[Scoped]
final class CurrentUserResolver extends Resolver implements CurrentUserResolverContract
{
    public function __construct(private readonly Guard $auth) {}

    public function resolve(): Option
    {
        $user = $this->auth->user();

        if ($user instanceof User) {
            return new Some(new CurrentUser($user->id, $user->name));
        }

        return None::create();
    }
}
