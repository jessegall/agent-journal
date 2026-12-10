<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\StopProcessRun;

use App\Deprecated\Processes\ProcessCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * A user, or the actor who runs it, stops a run: no further segment starts, and what was captured stays readable.
 *
 * @extends ProcessCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class StopProcessRunCommand extends ProcessCommand
{
    public function __construct(public string $runId, public string $reason) {}
}
