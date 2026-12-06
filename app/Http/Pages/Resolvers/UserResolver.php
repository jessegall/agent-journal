<?php

declare(strict_types=1);

namespace App\Http\Pages\Resolvers;

use App\Access\Models\User;
use App\Http\Actors\CurrentUser;
use App\Http\Pages\PageDataResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Auth\Guard;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * @extends PageDataResolver<Option<CurrentUser>>
 */
#[Scoped]
final class UserResolver extends PageDataResolver
{
    public function __construct(private readonly Guard $auth) {}

    protected function resolveValue(): Option
    {
        $user = $this->auth->user();

        if ($user instanceof User) {
            return new Some(new CurrentUser($user->id, $user->name));
        }

        return None::create();
    }
}
