<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ResumeTaskRun;

use App\Bus\Results\AfterCommit;
use App\Processes\Contracts\RunClaims;
use App\Processes\Exceptions\RunClaimRefused;
use App\States\Contracts\Work\CallerStackTargets;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskRunClaimed;
use Domain\Tasks\Events\TaskRunResumeRequested;
use Domain\Tasks\Exceptions\TaskRunFinished;
use Domain\Tasks\Exceptions\TaskRunStale;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskRun;
use Generator;
use Illuminate\Contracts\Events\Dispatcher;

final readonly class ResumeTaskRunHandler extends TaskCommandHandler
{
    public function __construct(
        private RunClaims $claims,
        private CallerStackTargets $targets,
        private Dispatcher $events,
    ) {}

    /**
     * Claims the task's current started run for the actor through the task's current holder and puts that exact run
     * on the stacks of the actor's admitted sessions. The run and any held frame keep their identity.
     *
     * @return Generator<int, AfterCommit, null, int>
     *
     * @throws TaskRunFinished
     * @throws TaskRunStale
     * @throws RunClaimRefused
     */
    public function handle(ResumeTaskRunCommand $command, Task $task): Generator
    {
        $run = TaskRun::ownForUpdate($command->runId);

        if ($run->isFinished()) {
            throw TaskRunFinished::forRun($run->id);
        }

        if ($task->status !== TaskStatus::Started || ! $task->isCurrentRun($run->run_number)) {
            throw TaskRunStale::forRun($task->number, $run->run_number);
        }

        $actor = $command->dispatchedBy();
        $claim = $this->claims->take($run->assignmentIdentity(), $task->assignmentIdentity(), $actor);

        foreach ($this->targets->ofCaller() as $target) {
            $this->events->dispatch(new TaskRunResumeRequested($target, $task->id));
        }

        yield new TaskRunClaimed($task->id, $run->run_number, $actor, $claim->assignmentIds())->afterCommit();

        return $run->run_number;
    }
}
