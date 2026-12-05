<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A piece of a segment's output was stored and its row committed, so a reader may read up to its end.
 */
final readonly class OutputChunkCommitted implements ProcessEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $segmentRunId,
        public string $stream,
        public int $offset,
        public int $length,
    ) {}
}
