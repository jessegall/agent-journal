<?php

declare(strict_types=1);

namespace Domain\Memory\Events;

use App\Actors\ActorReference;
use App\Bus\Results\DefersUntilCommit;

/**
 * Its owner weighed the memory again while reviewing its memories; a weight of nought removes it at the next
 * compaction.
 */
final readonly class MemoryWeighed implements MemoryEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $memoryId,
        public ActorReference $owner,
        public int $number,
    ) {}
}
