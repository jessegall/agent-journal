<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\StopLeftoverProcesses;

use App\Deprecated\Processes\ProcessCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * A user asks that whatever of a lost run still runs on its host is stopped: its supervisor, when it reconnects,
 * starts nothing more and stops.
 *
 * @extends ProcessCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class StopLeftoverProcessesCommand extends ProcessCommand
{
    public function __construct(public string $runId) {}
}
