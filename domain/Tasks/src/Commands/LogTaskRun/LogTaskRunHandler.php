<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\LogTaskRun;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Exceptions\TaskRunMissing;
use Domain\Tasks\Exceptions\TaskRunOfAnotherActor;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskLogEntry;
use Domain\Tasks\Resolvers\TaskLogEntryResolver;
use Domain\Tasks\Resolvers\TaskRunResolver;

final readonly class LogTaskRunHandler extends TaskCommandHandler
{
    public function __construct(
        #[Resolver]
        private TaskRunResolver $taskRunResolver,
        #[Resolver]
        private TaskLogEntryResolver $taskLogEntryResolver,
    ) {}

    /**
     * The new entry's id; a run that is not the task's current one is refused.
     *
     * @throws TaskRunOfAnotherActor
     * @throws TaskRunMissing
     */
    public function handle(LogTaskRunCommand $command, Task $task): string
    {
        $this->assertCurrentTaskRun($task, $command->runNumber);
        $run = $this->taskRunResolver->numberedFor($task, $command->runNumber)->one()->resolve();

        $sequence = $this->taskLogEntryResolver->nextSequenceFor($task)->resolve();

        return TaskLogEntry::create($task, $run, $command->dispatchedBy(), $command->text, $sequence)->getKey();
    }
}
