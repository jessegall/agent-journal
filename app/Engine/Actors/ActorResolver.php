<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use Override;

/**
 * Reads an actor by its id: the actor of a user or of an agent.
 */
final readonly class ActorResolver implements Contracts\ActorResolver
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorOf(string $id): Actor
    {
        return Models\Actor::query()->findOrFail($id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findActor(string $id): Option
    {
        return Models\Actor::query()->whereKey($id)->option();
    }
}
