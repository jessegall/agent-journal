<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ResumeTaskRun;

use App\Bus\Attributes\Atomic;
use App\Projects\Exceptions\ModelMissing;
use App\States\Contracts\Work\CallerStackTargetReader;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Commands\TakeTask\TakeTaskCommand;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskRunResumeRequested;
use Domain\Tasks\Exceptions\TaskRunFinished;
use Domain\Tasks\Exceptions\TaskRunStale;
use Domain\Tasks\Exceptions\TaskRunTaken;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskRun;
use Domain\Tasks\Resolvers\TaskResolver;
use Generator;

// ----------[ Scopes ]----------

#[Scoped(Task::class, new PredicateScope('hasRun', new Bind('runId')))]

// ----------[ Attributes ]----------

#[Atomic]

final readonly class ResumeTaskRunHandler extends TaskCommandHandler
{
    /**
     * @param  TaskResolver<Task>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private TaskResolver $task,

        // ----------[ Dependencies ]----------

        private CallerStackTargetReader $targets,

    ) {}

    /**
     * Assigns the task of its current started run to the actor and puts that exact run on the stacks of the actor's
     * admitted sessions. The run and any held frame keep their identity.
     *
     * @return Generator<int, TakeTaskCommand|TaskRunResumeRequested, null, int>
     *
     * @throws TaskRunFinished
     * @throws TaskRunStale
     * @throws TaskRunTaken
     */
    public function handle(ResumeTaskRunCommand $command): Generator
    {
        $task = $this->task->resolve();

        $run = $this->currentRunOf($task, $command->runId);
        $taskId = $task->id;

        yield new TakeTaskCommand($taskId, $run->run_number);

        foreach ($this->targets->ofCaller() as $target) {
            yield new TaskRunResumeRequested($target, $taskId);
        }

        return $run->run_number;
    }

    /**
     * The task's run of this id, refused when it finished or is no longer the task's current run.
     *
     * @throws TaskRunFinished
     * @throws TaskRunStale
     */
    private function currentRunOf(Task $task, string $runId): TaskRun
    {
        $runs = $task->getTaskRuns([$runId]);
        $run = $runs->first() ?? throw ModelMissing::for(TaskRun::class, $runId);

        if ($run->isFinished()) {
            throw TaskRunFinished::forRun($run->id);
        }

        if ($this->hasNoCurrentRun($task, $run)) {
            throw TaskRunStale::forRun($task->number, $run->run_number);
        }

        return $run;
    }

    private function hasNoCurrentRun(\Domain\Tasks\Models\Task $task, \Domain\Tasks\Models\TaskRun $run): bool
    {
        return $task->status !== TaskStatus::Started || ! $task->isCurrentRun($run->run_number);
    }
}
