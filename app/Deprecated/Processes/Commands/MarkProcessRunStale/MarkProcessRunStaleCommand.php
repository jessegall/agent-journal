<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\MarkProcessRunStale;

use App\Deprecated\Processes\ProcessCommand;

/**
 * Marks one process run stale. Only MarkRunsStale, StopLeftoverProcesses, StopProcessRun run it.
 *
 * @extends ProcessCommand<null>
 *
 * @deprecated
 */
final readonly class MarkProcessRunStaleCommand extends ProcessCommand
{
    public function __construct(public string $processRunId, public string $reason) {}
}
