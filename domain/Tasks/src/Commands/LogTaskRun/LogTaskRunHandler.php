<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\LogTaskRun;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Exceptions\TaskRunMissing;
use Domain\Tasks\Exceptions\TaskRunOfAnotherActor;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskLogEntry;
use Domain\Tasks\Resolvers\TaskResolver;

final readonly class LogTaskRunHandler extends TaskCommandHandler
{
    /**
     * @param  TaskResolver<Task>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private TaskResolver $task,

    ) {}

    /**
     * The new entry's id; a run that is not the task's current one is refused.
     *
     * @throws TaskRunOfAnotherActor
     * @throws TaskRunMissing
     */
    public function handle(LogTaskRunCommand $command): TaskLogEntry
    {
        $task = $this->task->resolve();

        $run = $this->requireCurrentRun($task, $command->runNumber);

        $sequence = $task->next_log_sequence;

        return $task->createTaskLogEntry($run, $command->actor(), $command->text, $sequence);
    }
}
