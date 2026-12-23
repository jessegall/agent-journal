<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Attributes\ActorKey;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorType;
use App\Models\User;
use Override;

/**
 * The users who sign in, as a type of actor a command may be for.
 */
#[ActorKey('User')]
final readonly class UserActorType implements ActorType
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function includes(Actor $actor): bool
    {
        return $this->includesAnyOf([$actor->actorId()]);
    }

    /**
     * Whether one of the actors is a user.
     *
     * @param  list<string>  $actorIds
     * @return bool
     */
    public function includesAnyOf(array $actorIds): bool
    {
        return User::query()->whereKey($actorIds)->exists();
    }
}
