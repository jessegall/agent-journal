<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\StartTask;

use App\Actors\ActorReference;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandFacts;
use App\Processes\Contracts\RunClaims;
use App\States\Contracts\Work\CallerStackTargets;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Contracts\TaskWaitRepository;
use Domain\Tasks\Dtos\TaskWaitLink;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskRunClaimed;
use Domain\Tasks\Events\TaskWorkAccepted;
use Domain\Tasks\Exceptions\TaskRestartRefused;
use Domain\Tasks\Exceptions\TaskRunTaken;
use Domain\Tasks\Exceptions\TaskWaitsUnmet;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskRun;
use Domain\Tasks\Support\TaskGraphLock;
use Generator;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Resolves the session after every middleware, then starts the task for it under the task's row lock and answers the
 * run number: the same session's active run is kept, another session's run is not taken. The start's fact waits for
 * the run and claim work, and its transaction listeners run before the reply.
 */
#[AtomicChildren('Task work and the run claim must agree.')]
final readonly class StartTaskHandler extends TaskCommandHandler
{
    public function __construct(
        private CommandFacts $facts,
        private RunClaims $claims,
        private TaskWaitRepository $waits,
        private TaskGraphLock $graphLock,
        private CallerStackTargets $targets,
        private Dispatcher $events,
    ) {}

    /**
     * Starts the run for whoever acts, a user or an agent alike, and claims it for them; another actor's standing
     * claim on a started task is not taken. A fresh start, of an open or a blocked task, waits until every task it
     * waits for is finished or skipped; a repeat start of a started task keeps its run.
     *
     * @throws TaskRestartRefused
     * @throws TaskRunTaken
     * @throws TaskWaitsUnmet
     */
    public function handle(StartTaskCommand $command, Task $subject): int
    {
        $task = $this->graphLock->lockForStart($subject);
        $actor = $command->dispatchedBy();
        $this->requireRunNotTaken($task, $actor);

        if ($task->status !== TaskStatus::Started) {
            $this->assertWaitsMet($task);
        }

        $this->facts->holdUntilReturn(function () use ($task, $actor): Generator {
            $task->start($actor);
            $run = TaskRun::create($task, $actor);
            $claim = $this->claims->take($run->assignmentIdentity(), $task->assignmentIdentity(), $actor);

            yield new TaskRunClaimed($task->id, $run->run_number, $actor, $claim->assignmentIds())->afterCommit();
        });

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
    private function requireRunNotTaken(Task $task, ActorReference $actor): void
    {
        if ($task->status !== TaskStatus::Started) {
            return;
        }

        $run = $task->currentRun();

        if ($run === null) {
            return;
        }

        $otherHolder = $this->claims->holderOf($run->assignmentIdentity())
            ->filter(fn (ActorReference $holder) => ! $holder->isSameAs($actor));

        if ($otherHolder->isDefined()) {
            throw TaskRunTaken::forTask($task);
        }
    }
}
