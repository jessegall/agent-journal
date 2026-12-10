<?php

declare(strict_types=1);

namespace Domain\Memory\Events;

use App\Actors\ActorReference;

/**
 * Its owner weighed the memory again while reviewing its memories; a weight of nought removes it at the next
 * compaction.
 *
 * @deprecated
 */
final readonly class MemoryWeighed implements MemoryEvent
{
    public function __construct(
        public string $memoryId,
        public ActorReference $owner,
        public int $number,
    ) {}
}
