<?php

declare(strict_types=1);

namespace Domain\Memory\Events;

/**
 * A memory was made for an actor.
 */
final readonly class MemoryCreated implements MemoryEvent
{
    public function __construct(public string $memoryId, public int $number, public string $actorId) {}
}
