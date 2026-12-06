<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\StartTask;

use App\Actors\ActorReference;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandFactCollector;
use App\States\Contracts\Work\CallerStackTargetReader;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Contracts\TaskWaitRepository;
use Domain\Tasks\Dtos\TaskWaitLink;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskHeld;
use Domain\Tasks\Events\TaskWorkAccepted;
use Domain\Tasks\Exceptions\TaskRestartRefused;
use Domain\Tasks\Exceptions\TaskRunTaken;
use Domain\Tasks\Exceptions\TaskWaitsUnmet;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskRun;
use Domain\Tasks\Resolvers\TaskRunResolver;
use Domain\Tasks\Support\TaskGraphLock;
use Domain\Tasks\Support\TaskHolderService;
use Generator;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Resolves the session after every middleware, then starts the task for it under the task's row lock and answers the
 * run number: the same session's active run is kept, another session's run is not taken. The start's fact waits for
 * the run and the task's assignment, and its transaction listeners run before the reply.
 */
#[AtomicChildren('The started task and its assignment to the actor must agree.')]
final readonly class StartTaskHandler extends TaskCommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private TaskRunResolver $run,

        // ----------[ Dependencies ]----------

        private CommandFactCollector $facts,
        private TaskHolderService $holders,
        private TaskWaitRepository $waits,
        private TaskGraphLock $graphLock,
        private CallerStackTargetReader $targets,
        private Dispatcher $events,

    ) {}

    /**
     * Starts the run for whoever acts, a user or an agent alike, and assigns the task to them; a started task another
     * actor holds is not taken. A fresh start, of an open or a blocked task, waits until every task it
     * waits for is finished or skipped; a repeat start of a started task keeps its run.
     *
     * @throws TaskRestartRefused
     * @throws TaskRunTaken
     * @throws TaskWaitsUnmet
     */
    public function handle(StartTaskCommand $command, Task $targetTask): int
    {
        $task = $this->graphLock->lockForStart($targetTask);
        $actor = $command->dispatchedBy();
        $this->assertRunNotTaken($task, $actor);

        if ($task->status !== TaskStatus::Started) {
            $this->assertWaitsMet($task);
        }

        $this->facts->holdUntilReturn(fn (): Generator => $this->startAndTake($task, $actor));

        $this->facts->runTransactionListeners();

        foreach ($this->targets->ofCaller() as $target) {
            $this->events->dispatch(new TaskWorkAccepted($target, $task->id));
        }

        return $task->run_number;
    }

    /**
     * @throws TaskWaitsUnmet
     */
    private function assertWaitsMet(Task $task): void
    {
        $waitsFor = $this->waits->waitsOf($task->id)->waitsFor;

        $waits = array_filter(
            $waitsFor,
            fn (TaskWaitLink $link) => ! $link->isSatisfied,
        );

        $unmet = array_values($waits);

        if ($unmet === []) {
            return;
        }

        $prerequisites = array_map(
            fn (TaskWaitLink $link) => $link->number === null ? 'a removed task' : "task {$link->number}",
            $unmet,
        );

        throw TaskWaitsUnmet::forTask($task->number, $prerequisites);
    }

    /**
     * @throws TaskRunTaken
     */
    private function assertRunNotTaken(Task $task, ActorReference $actor): void
    {
        if ($task->status !== TaskStatus::Started) {
            return;
        }

        $otherHolder = $this->holders->holderOf($task)
            ->filterNot(fn (ActorReference $holder) => $holder->isSameAs($actor));

        if ($otherHolder->isDefined()) {
            throw TaskRunTaken::forTask($task);
        }
    }

    /**
     * The task's current run, opened by the starter the first time it is asked for.
     */
    private function currentRunOf(Task $task, ActorReference $starter): TaskRun
    {
        $current = $this->run->numberedFor($task, $task->run_number)->optional()->resolve();

        return $current->getOrCall(fn (): TaskRun => TaskRun::create($task, $starter));
    }

    private function startAndTake(Task $task, ActorReference $actor): Generator
    {
        $task->start($actor);
        $run = $this->currentRunOf($task, $actor);
        $assignment = $this->holders->take($task, $actor);

        yield new TaskHeld(
            $task->id,
            $run->run_number,
            $actor,
            $assignment->reference->id,
        )->afterCommit();
    }
}
