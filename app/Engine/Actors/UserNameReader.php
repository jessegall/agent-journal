<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\ActorNameSource;
use App\Models\User;

/**
 * The names of the users who sign in, by their actor id.
 */
final readonly class UserNameReader implements ActorNameSource
{
    public function namesOf(array $actorIds): array
    {
        $users = User::query()->findMany($actorIds);

        return $users->pluck('name', 'id')->all();
    }
}
