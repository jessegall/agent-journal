<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RunTaskCheck;

use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\ActorScope;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Exceptions\TaskCheckRefused;
use Domain\Tasks\Exceptions\TaskRunMissing;
use Domain\Tasks\Exceptions\TaskRunOfAnotherActor;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskCheck;
use Domain\Tasks\Resolvers\TaskResolver;
use Domain\Tasks\Support\Exceptions\ProcessRunOfAnotherActor;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(ProcessRun::class, new ActorScope('actor'))]

#[Scoped(Task::class, [
    new PredicateScope('acrossProjects'),
    new PredicateScope('checkedByProcessRun', new Bind('processRunId')),
])]

final readonly class RunTaskCheckHandler extends TaskCommandHandler
{
    /**
     * @param  TaskResolver<Task>  $task
     * @param  TaskResolver<Option<Task>>  $checkedTask
     * @param  ProcessRunResolver<Option<ProcessRun>>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Scoped]
        private TaskResolver $task,

        #[Optional]
        private TaskResolver $checkedTask,

        #[Optional, Bind('processRunId')]
        private ProcessRunResolver $run,

    ) {}

    /**
     * The new check's id; a run that is not the task's current one, a process run another caller opened, and a process
     * run that already checks a task run are refused.
     *
     * @throws TaskRunOfAnotherActor
     * @throws TaskRunMissing
     * @throws ProcessRunOfAnotherActor
     * @throws TaskCheckRefused
     */
    public function handle(RunTaskCheckCommand $command): TaskCheck
    {
        $task = $this->task->resolve();

        $run = $this->requireCurrentRun($task, $command->runNumber);

        $caller = $command->actor();
        $processRunId = $command->processRunId;

        $this->assertCheckAvailable($processRunId);

        return $run->createTaskCheck($command->operation, $caller, $processRunId);
    }

    private function assertCheckAvailable(string $processRunId): void
    {
        if (! $this->run->exists()) {
            throw ProcessRunOfAnotherActor::forRun($processRunId);
        }

        if ($this->checkedTask->exists()) {
            throw TaskCheckRefused::alreadyRegistered($processRunId);
        }
    }
}
