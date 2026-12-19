<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorType;
use App\Models\User;
use Override;

/**
 * The robots of the test domain, a type of actor no user belongs to.
 */
final readonly class RobotActorType implements ActorType
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'Robot';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function includes(Actor $actor): bool
    {
        return User::query()->whereKey($actor->actorId())->doesntExist();
    }
}
