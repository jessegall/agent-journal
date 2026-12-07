<?php

declare(strict_types=1);

namespace Domain\Memory\Dtos\Support;

use App\Actors\ActorReference;

/**
 * One of an actor's own memories, by its id.
 */
final readonly class MemoryCardSelection
{
    public function __construct(
        public ActorReference $owner,
        public string $memoryId,
    ) {}
}
