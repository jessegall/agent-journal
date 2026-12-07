<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\TakeTask;

use App\Bus\Attributes\HandledBy;
use Domain\Tasks\TaskCommand;

/**
 * The acting actor takes a started task's run: the task is assigned to them, or kept when they hold it already; only
 * starting a task and resuming its run run it.
 *
 * @extends TaskCommand<null>
 */
#[HandledBy(TakeTaskHandler::class)]
final readonly class TakeTaskCommand extends TaskCommand
{
    public function __construct(
        public string $taskId,
        public int $runNumber,
    ) {}
}
