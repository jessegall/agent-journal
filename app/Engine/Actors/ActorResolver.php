<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use Override;

/**
 * Reads an actor by its id: the actor of a user or of an agent. One request or job reads each actor once, as many parts
 * of it ask for the same one.
 */
final class ActorResolver implements Contracts\ActorResolver
{
    /**
     * The actors read so far, by their id.
     *
     * @var array<string, Models\Actor>
     */
    private array $actors = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorOf(string $id): Actor
    {
        return $this->actors[$id] ??= Models\Actor::query()->findOrFail($id);
    }

    /**
     * Keeps the actor as it was just made, so nothing has to read it.
     */
    public function keep(Models\Actor $actor): void
    {
        $this->actors[$actor->id] = $actor;
    }

    /**
     * Has the actor read again, as it changed.
     */
    public function forget(string $id): void
    {
        unset($this->actors[$id]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findActor(string $id): Option
    {
        if (! array_key_exists($id, $this->actors)) {
            // An actor that is not there may still be made in this request, so only one that is found is kept.
            foreach (Models\Actor::findById($id) as $found) {
                $this->actors[$id] = $found;
            }
        }

        return Option::fromArraysValue($this->actors, $id);
    }
}
