<?php

declare(strict_types=1);

namespace Domain\Memory\Events;

/**
 * A memory was created.
 */
final readonly class MemoryCreated implements MemoryEvent
{
    public function __construct(public string $memoryId, public int $number) {}
}
