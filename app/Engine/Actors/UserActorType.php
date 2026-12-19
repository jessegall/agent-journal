<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorType;
use App\Models\User;
use Override;

/**
 * The users who sign in, as a type of actor a command may be for.
 */
final readonly class UserActorType implements ActorType
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'User';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function includes(Actor $actor): bool
    {
        return User::query()->whereKey($actor->actorId())->exists();
    }
}
