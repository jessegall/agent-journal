<?php

declare(strict_types=1);

namespace Domain\Memory\Events;

use App\Actors\ActorReference;

/**
 * A memory was saved for an actor.
 *
 * @deprecated
 */
final readonly class MemorySaved implements MemoryEvent
{
    public function __construct(
        public string $memoryId,
        public ActorReference $owner,
        public int $number,
    ) {}
}
