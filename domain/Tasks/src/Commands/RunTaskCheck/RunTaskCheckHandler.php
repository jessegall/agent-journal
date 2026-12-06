<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RunTaskCheck;

use App\Actors\ActorReference;
use App\Processes\Contracts\ProcessRunRepository;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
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

// ----------[ Resolver Scopes ]----------

#[Scoped(Task::class, [
    new PredicateScope('acrossProjects'),
    new PredicateScope('checkedByProcessRun', new Bind('processRunId')),
])]

final readonly class RunTaskCheckHandler extends TaskCommandHandler
{
    /**
     * @param  TaskResolver<Option<Task>>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private TaskResolver $task,

        // ----------[ Dependencies ]----------

        private ProcessRunRepository $processRuns,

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
    public function handle(RunTaskCheckCommand $command, Task $task): string
    {
        $run = $this->requireCurrentRun($task, $command->runNumber);
        $caller = $command->actor();

        $this->processRuns->actorOf($command->processRunId)
            ->filter(fn (ActorReference $opener) => $opener->isSameAs($caller))
            ->getOrThrow(ProcessRunOfAnotherActor::forRun($command->processRunId));

        if ($this->task->exists()) {
            throw TaskCheckRefused::alreadyRegistered($command->processRunId);
        }

        return TaskCheck::create($run, $command->operation, $caller, $command->processRunId)->getKey();
    }
}
