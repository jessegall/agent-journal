<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\MoveOutput;

use App\Deprecated\Processes\ProcessCommand;

/**
 * The actor who runs a timed command moves it on once it outlasted the foreground wait: the run goes on under a
 * number the agent reads it by, or, when it ended first, its result answers and it gets no number.
 *
 * @extends ProcessCommand<int>
 *
 * @deprecated
 */
final readonly class MoveOutputCommand extends ProcessCommand
{
    public function __construct(public string $runId) {}
}
