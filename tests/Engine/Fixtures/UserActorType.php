<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorType;
use App\Models\User;
use Override;

/**
 * The users who sign in, as the actor type of the test domain's user-only command.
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
