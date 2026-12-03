<?php

declare(strict_types=1);

namespace Domain\Memory\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A memory's text or weight was revised.
 */
final readonly class MemoryRevised implements MemoryEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $memoryId,
    ) {}
}
