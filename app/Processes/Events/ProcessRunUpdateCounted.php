<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Processes\Contracts\ProcessRunEvent;

/**
 * A process run took the next number for an update its host reports.
 */
final readonly class ProcessRunUpdateCounted implements ProcessEvent, ProcessRunEvent
{
    use DefersUntilCommit;

    public function __construct(public string $runId, public int $sequence) {}
}
