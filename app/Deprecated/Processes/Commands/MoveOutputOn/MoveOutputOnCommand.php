<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\MoveOutputOn;

use App\Deprecated\Processes\ProcessCommand;

/**
 * Moves a run's command on past its agent's wait under the run's numbered output, made the first time, after the
 * seconds the agent waited. Only starting a process and moving an output on run it. Answers the output's number.
 *
 * @extends ProcessCommand<int>
 *
 * @deprecated
 */
final readonly class MoveOutputOnCommand extends ProcessCommand
{
    public function __construct(public string $processRunId, public int $waitedSeconds) {}
}
