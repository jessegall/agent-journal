<?php

declare(strict_types=1);

namespace Domain\Memory\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A memory was saved for an actor.
 */
final readonly class MemorySaved implements MemoryEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $memoryId,
    ) {}
}
