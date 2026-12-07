<?php

declare(strict_types=1);

namespace App\Processes\Commands\MarkProcessRunStale;

use App\Bus\Attributes\HandledBy;
use App\Processes\ProcessCommand;

/**
 * Marks one process run stale. Only MarkRunsStale, StopLeftoverProcesses, StopProcessRun run it.
 *
 * @extends ProcessCommand<null>
 */
#[HandledBy(MarkProcessRunStaleHandler::class)]
final readonly class MarkProcessRunStaleCommand extends ProcessCommand
{
    public function __construct(public string $processRunId, public string $reason) {}
}
