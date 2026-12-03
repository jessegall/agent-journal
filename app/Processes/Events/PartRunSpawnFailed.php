<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Processes\Contracts\PartRunEvent;

/**
 * A part of a run could not start its process.
 */
final readonly class PartRunSpawnFailed implements PartRunEvent, ProcessEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $partId,
        public string $reason,
    ) {}
}
