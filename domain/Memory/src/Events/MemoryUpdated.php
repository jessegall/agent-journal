<?php

declare(strict_types=1);

namespace Domain\Memory\Events;

/**
 * A memory changed.
 */
final readonly class MemoryUpdated implements MemoryEvent
{
    public function __construct(public string $memoryId, public int $number) {}
}
