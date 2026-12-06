<?php

declare(strict_types=1);

namespace Domain\Memory\Events;

use App\Actors\ActorReference;
use App\States\Contracts\Events\Event;
use Domain\Memory\MemoryEntity;

/**
 * A fact about memories: every event of that subject implements it, so a listener typed on it receives them all.
 */
interface MemoryEvent extends Event, MemoryEntity
{
    public string $memoryId { get; }

    public ActorReference $owner { get; }

    public int $number { get; }
}
