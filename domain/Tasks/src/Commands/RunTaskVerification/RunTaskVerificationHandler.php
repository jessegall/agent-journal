<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RunTaskVerification;

use App\Actors\ActorReference;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Exceptions\TaskRunMissing;
use Domain\Tasks\Exceptions\TaskRunOfAnotherActor;
use Domain\Tasks\Exceptions\TaskVerificationRefused;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskVerification;
use Domain\Tasks\Resolvers\TaskResolver;
use Domain\Tasks\Support\Exceptions\ProcessRunOfAnotherActor;
use PhpOption\Option;

/**
 * @deprecated
 */
final readonly class RunTaskVerificationHandler extends TaskCommandHandler
{
    /**
     * @param  TaskResolver<Task>  $task
     * @param  TaskResolver<Option<Task>>  $checkedTask
     * @param  ProcessRunResolver<Option<ProcessRun>>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private TaskResolver $task,

        #[Optional]
        private TaskResolver $checkedTask,

        #[Optional]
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
        $task = $this->task->byId($command->taskId)->resolve();

        $run = $this->requireCurrentRun($task, $command->runNumber);

        $caller = $command->actor();
        $processRunId = $command->processRunId;

        $this->assertVerificationAvailable($processRunId, $command->actor());

        return $run->createTaskVerification($command->operation, $caller, $processRunId);
    }

    private function assertVerificationAvailable(string $processRunId, ActorReference $actor): void
    {
        if (! $this->run->ownedBy($actor)->byId($processRunId)->exists()) {
            throw ProcessRunOfAnotherActor::forRun($processRunId);
        }

        if ($this->checkedTask->acrossProjects()->checkedByProcessRun($processRunId)->exists()) {
            throw TaskVerificationRefused::alreadyRegistered($processRunId);
        }
    }
}
