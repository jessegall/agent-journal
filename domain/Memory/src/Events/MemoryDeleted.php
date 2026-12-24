<?php

declare(strict_types=1);

namespace Domain\Memory\Events;

/**
 * A memory of the actor was deleted.
 */
final readonly class MemoryDeleted implements MemoryEvent
{
    public function __construct(public string $memoryId, public int $number, public string $actorId) {}
}
