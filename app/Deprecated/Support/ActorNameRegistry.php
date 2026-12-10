<?php

declare(strict_types=1);

namespace App\Deprecated\Support;

use App\Deprecated\Actors\ActorReference;

/**
 * The display names read for a batch of actors, by actor type and id.
 *
 * @deprecated
 */
final readonly class ActorNameRegistry
{
    /**
     * @param  array<string, array<string, string>>  $namesByType  the names of each actor type, keyed by actor id
     */
    public function __construct(public array $namesByType) {}

    /**
     * The actor's name, or null when the actor was not read or the current actor may not see it.
     */
    public function nameOf(ActorReference $actor): string|null
    {
        return $this->namesByType[$actor->type][$actor->id] ?? null;
    }
}
