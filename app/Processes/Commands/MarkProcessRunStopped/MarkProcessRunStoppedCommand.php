<?php

declare(strict_types=1);

namespace App\Processes\Commands\MarkProcessRunStopped;

use App\Bus\Attributes\HandledBy;
use App\Processes\ProcessCommand;

/**
 * Records that a run stopped, for the reason given. Only recording a run's events and stopping a run run it.
 *
 * @extends ProcessCommand<null>
 */
#[HandledBy(MarkProcessRunStoppedHandler::class)]
final readonly class MarkProcessRunStoppedCommand extends ProcessCommand
{
    public function __construct(public string $processRunId, public string $reason) {}
}
