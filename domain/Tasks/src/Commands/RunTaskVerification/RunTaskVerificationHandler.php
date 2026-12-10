<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RunTaskVerification;

use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\ActorScope;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Exceptions\TaskRunMissing;
use Domain\Tasks\Exceptions\TaskRunOfAnotherActor;
use Domain\Tasks\Exceptions\TaskVerificationRefused;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskVerification;
use Domain\Tasks\Resolvers\TaskResolver;
use Domain\Tasks\Support\Exceptions\ProcessRunOfAnotherActor;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(ProcessRun::class, new ActorScope('actor'))]

final readonly class RunTaskVerificationHandler extends TaskCommandHandler
{
    /**
     * @param  TaskResolver<Task>  $task
     * @param  TaskResolver<Option<Task>>  $checkedTask
     * @param  ProcessRunResolver<Option<ProcessRun>>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private TaskResolver $task,

        #[Optional, Scoped(TaskResolver::ACROSS_PROJECTS, TaskResolver::CHECKED_BY_PROCESS_RUN, 'processRunId')]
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
     * @throws TaskVerificationRefused
     */
    public function handle(RunTaskVerificationCommand $command): TaskVerification
    {
        $task = $this->task->resolve();

        $run = $this->requireCurrentRun($task, $command->runNumber);

        $caller = $command->actor();
        $processRunId = $command->processRunId;

        $this->assertVerificationAvailable($processRunId);

        return $run->createTaskVerification($command->operation, $caller, $processRunId);
    }

    private function assertVerificationAvailable(string $processRunId): void
    {
        if (! $this->run->exists()) {
            throw ProcessRunOfAnotherActor::forRun($processRunId);
        }

        if ($this->checkedTask->exists()) {
            throw TaskVerificationRefused::alreadyRegistered($processRunId);
        }
    }
}
