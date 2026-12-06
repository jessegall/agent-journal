<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ResumeTaskRun;

use App\Projects\Exceptions\ModelMissing;
use App\Bus\Results\AfterCommit;
use App\States\Contracts\Work\CallerStackTargetReader;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskHeld;
use Domain\Tasks\Events\TaskRunResumeRequested;
use Domain\Tasks\Exceptions\TaskRunFinished;
use Domain\Tasks\Exceptions\TaskRunStale;
use Domain\Tasks\Exceptions\TaskRunTaken;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskRun;
use Domain\Tasks\Support\TaskHolderService;
use Generator;
use Illuminate\Contracts\Events\Dispatcher;

final readonly class ResumeTaskRunHandler extends TaskCommandHandler
{
    public function __construct(
        private TaskHolderService $holders,
        private CallerStackTargetReader $targets,
        private Dispatcher $events,
    ) {}

    /**
     * Assigns the task of its current started run to the actor and puts that exact run on the stacks of the actor's
     * admitted sessions. The run and any held frame keep their identity.
     *
     * @return Generator<int, AfterCommit, null, int>
     *
     * @throws TaskRunFinished
     * @throws TaskRunStale
     * @throws TaskRunTaken
     */
    public function handle(ResumeTaskRunCommand $command, Task $task): Generator
    {
        $run = $task->runs()->findOr($command->runId, ModelMissing::throwing()->for(TaskRun::class, $command->runId));

        if ($run->isFinished()) {
            throw TaskRunFinished::forRun($run->id);
        }

        if ($task->status !== TaskStatus::Started || ! $task->isCurrentRun($run->run_number)) {
            throw TaskRunStale::forRun($task->number, $run->run_number);
        }

        $actor = $command->actor();
        $assignment = $this->holders->take($task, $actor);

        foreach ($this->targets->ofCaller() as $target) {
            $this->events->dispatch(new TaskRunResumeRequested($target, $task->id));
        }

        yield new TaskHeld(
            $task->id,
            $run->run_number,
            $actor,
            $assignment->reference->id,
        )->afterCommit();

        return $run->run_number;
    }
}
