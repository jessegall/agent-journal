<?php

declare(strict_types=1);

namespace Domain\Memory\Events;

/**
 * An actor saved a memory.
 */
final readonly class MemoryCreated implements MemoryEvent
{
    public function __construct(
        public string $memoryId,
        public int $number,
        public string $actorId,
        public string $text,
    ) {}
}
