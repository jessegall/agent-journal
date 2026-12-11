<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\ActorNameSource;
use App\Models\User;

/**
 * The names of the users who sign in, by their actor id.
 */
final readonly class UserNames implements ActorNameSource
{
    public function namesOf(array $actorIds): array
    {
        return User::query()->findMany($actorIds)->pluck('name', 'id')->all();
    }
}
