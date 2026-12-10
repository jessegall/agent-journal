<?php

declare(strict_types=1);

namespace App\Processes\Commands\MoveOutputOn;

use App\Bus\Attributes\HandledBy;
use App\Processes\ProcessCommand;

/**
 * Moves a run's command on past its agent's wait under the run's numbered output, made the first time, after the
 * seconds the agent waited. Only starting a process and moving an output on run it. Answers the output's number.
 *
 * @extends ProcessCommand<int>
 */
#[HandledBy(MoveOutputOnHandler::class)]
final readonly class MoveOutputOnCommand extends ProcessCommand
{
    public function __construct(public string $processRunId, public int $waitedSeconds) {}
}
