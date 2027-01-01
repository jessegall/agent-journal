<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Attributes\ActorKey;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorType;
use App\Engine\Options\Option;
use App\Models\User;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The users who sign in, as a type of actor a command may be for.
 */
#[Scoped]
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

    /**
     * The first actor id that belongs to a user, in the order given.
     *
     * @param  list<string>  $actorIds
     * @return Option<string>
     */
    public function firstAmong(array $actorIds): Option
    {
        return Option::fromArraysValue($this->among($actorIds), 0);
    }

    /**
     * The user ids among the actors, in their original order.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function among(array $actorIds): array
    {
        $users = User::query()->whereKey($actorIds)->pluck('id')->all();

        return array_values(array_filter($actorIds, static fn (string $id): bool => in_array($id, $users, true)));
    }
}
