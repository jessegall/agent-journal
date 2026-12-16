<?php

declare(strict_types=1);

namespace Domain\Memory\Events;

/**
 * An actor gave new weights to some of its memories.
 */
final readonly class MemoriesWeighed implements MemoryEvent
{
    /**
     * @param  string  $actorId
     * @param  list<string>  $memoryIds
     */
    public function __construct(public string $actorId, public array $memoryIds) {}
}
