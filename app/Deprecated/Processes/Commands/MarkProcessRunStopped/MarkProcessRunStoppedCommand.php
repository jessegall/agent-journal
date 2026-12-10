<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\MarkProcessRunStopped;

use App\Deprecated\Processes\ProcessCommand;

/**
 * Records that a run stopped, for the reason given. Only recording a run's events and stopping a run run it.
 *
 * @extends ProcessCommand<null>
 *
 * @deprecated
 */
final readonly class MarkProcessRunStoppedCommand extends ProcessCommand
{
    public function __construct(public string $processRunId, public string $reason) {}
}
