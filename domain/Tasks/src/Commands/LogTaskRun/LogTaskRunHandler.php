<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\LogTaskRun;

use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Exceptions\TaskRunMissing;
use Domain\Tasks\Exceptions\TaskRunOfAnotherActor;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskLogEntry;

final readonly class LogTaskRunHandler extends TaskCommandHandler
{
    /**
     * The new entry's id; a run that is not the task's current one is refused.
     *
     * @throws TaskRunOfAnotherActor
     * @throws TaskRunMissing
     */
    public function handle(LogTaskRunCommand $command, Task $task): string
    {
        $run = $this->requireCurrentRun($task, $command->runNumber);

        $sequence = $task->nextLogSequence();

        return TaskLogEntry::create($task, $run, $command->actor(), $command->text, $sequence)->getKey();
    }
}
