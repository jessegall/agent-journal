<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\StartTask;

use App\Actors\ActorReference;
use App\Bus\Attributes\Atomic;
use App\Bus\Attributes\HoldsFacts;
use App\Bus\Contracts\AdvisoryLock;
use App\States\Contracts\Work\CallerStackTargetReader;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Tasks\Commands\Support\LocksTaskGraph;
use Domain\Tasks\Commands\Support\ResolvesTaskWaits;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Commands\TakeTask\TakeTaskCommand;
use Domain\Tasks\Dtos\TaskDependencyLink;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskWorkAccepted;
use Domain\Tasks\Exceptions\TaskDependenciesUnmet;
use Domain\Tasks\Exceptions\TaskRestartRefused;
use Domain\Tasks\Exceptions\TaskRunTaken;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskRun;
use Domain\Tasks\Resolvers\TaskResolver;
use Generator;

/**
 * Resolves the session after every middleware, then starts the task for it under the task's row lock and answers the
 * run number: the same session's active run is kept, another session's run is not taken. The start's fact waits for
 * the run and the task's assignment, and its transaction listeners run before the reply.
 */
#[Atomic]
#[HoldsFacts]
final readonly class StartTaskHandler extends TaskCommandHandler
{
    use LocksTaskGraph;
    use ResolvesTaskWaits;

    /**
     * @param  TaskResolver<Task>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private TaskResolver $task,

        // ----------[ Dependencies ]----------

        private AdvisoryLock $advisoryLock,
        private CallerStackTargetReader $targets,

    ) {}

    /**
     * Starts the run for whoever acts, a user or an agent alike, and assigns the task to them; a started task another
     * actor holds is not taken. A fresh start, of an open or a blocked task, waits until every task it
     * waits for is finished or skipped; a repeat start of a started task keeps its run.
     *
     * @return Generator<int, TakeTaskCommand|TaskWorkAccepted, mixed, int>
     *
     * @throws TaskRestartRefused
     * @throws TaskRunTaken
     * @throws TaskDependenciesUnmet
     */
    public function handle(StartTaskCommand $command): Generator
    {
        $targetTask = $this->task->resolve();

        $task = $this->lockTaskForStart($targetTask);

        $actor = $command->actor();

        if ($task->status !== TaskStatus::Started) {
            $this->assertWaitsMet($task);
        }

        $task->start($actor);

        $run = $this->currentRunOf($task, $actor);

        yield new TakeTaskCommand($task->id, $run->run_number);

        foreach ($this->targets->ofCaller() as $target) {
            yield new TaskWorkAccepted($target, $task->id);
        }

        return $task->run_number;
    }

    /**
     * @throws TaskDependenciesUnmet
     */
    private function assertWaitsMet(Task $task): void
    {
        $unmet = $this->unmetWaitsOf($task);

        if (! $this->hasUnmetDependencies($unmet)) {
            return;
        }

        $prerequisites = array_map(
            fn (TaskDependencyLink $link) => $link->number === null ? 'a removed task' : "task {$link->number}",
            $unmet,
        );

        throw TaskDependenciesUnmet::forTask($task->number, $prerequisites);
    }

    /**
     * The task's current run, opened by the starter the first time it is asked for.
     */
    private function currentRunOf(Task $task, ActorReference $starter): TaskRun
    {
        $current = $task->current_run;

        return $current->getOrCall(fn (): TaskRun => $task->createTaskRun($starter));
    }

    /** @phpstan-assert-if-true !array{} $unmet */
    private function hasUnmetDependencies(mixed $unmet): bool
    {
        return $unmet !== [];
    }
}
