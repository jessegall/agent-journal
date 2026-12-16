<?php

declare(strict_types=1);

namespace Domain\Memory\Events;

/**
 * An actor changed a memory.
 */
final readonly class MemoryUpdated implements MemoryEvent
{
    public function __construct(
        public string $memoryId,
        public int $number,
        public string $actorId,
        public string $text,
    ) {}
}
