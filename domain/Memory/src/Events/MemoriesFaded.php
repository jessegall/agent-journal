<?php

declare(strict_types=1);

namespace Domain\Memory\Events;

/**
 * An actor's memories lost one weight each, and those at weight 0 faded.
 */
final readonly class MemoriesFaded implements MemoryEvent
{
    /**
     * @param  string  $actorId
     * @param  list<string>  $memoryIds  every memory that was faded or lost a weight
     * @param  list<string>  $fadedIds  the memories that were removed
     */
    public function __construct(public string $actorId, public array $memoryIds, public array $fadedIds) {}
}
