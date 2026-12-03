<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Processes\Contracts\PartRunEvent;

/**
 * A part of a run captured its output up to a chunk.
 */
final readonly class PartRunCaptured implements PartRunEvent, ProcessEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $partId,
    ) {}
}
