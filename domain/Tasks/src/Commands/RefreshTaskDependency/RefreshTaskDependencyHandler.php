<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RefreshTaskDependency;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\AdvisoryLock;
use App\Projects\Exceptions\ModelMissing;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use Domain\Tasks\Commands\EndTaskStartWait\EndTaskStartWaitCommand;
use Domain\Tasks\Commands\Support\LocksTaskGraph;
use Domain\Tasks\Commands\Support\ResolvesTaskWaits;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Enums\TaskStartWaitEnd;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskStartWait;
use Domain\Tasks\Resolvers\TaskResolver;
use Generator;
use PhpOption\Option;

#[Atomic]
final readonly class RefreshTaskDependencyHandler extends TaskCommandHandler
{
    use LocksTaskGraph;
    use ResolvesTaskWaits;

    /**
     * @param  TaskResolver<Option<Task>>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind]
        private TaskResolver $task,

        // ----------[ Dependencies ]----------

        private AdvisoryLock $advisoryLock,

    ) {}

    /**
     * Reviews the wait under the graph lock, whoever's change asked for it: it ends once its task is started or ended, and otherwise names
     * the prerequisites still unmet under a newer version.
     *
     *
     * @return Generator<int, EndTaskStartWaitCommand, mixed, void>
     *
     * @throws ModelMissing
     */
    public function handle(RefreshTaskDependencyCommand $command): Generator
    {
        $found = $this->task->resolve();

        $waitId = $command->waitId;

        $missing = ModelMissing::for(TaskStartWait::class, $waitId);

        if ($found->isEmpty()) {
            throw $missing;
        }

        $task = $this->lockTaskForStart($found->get());
        $wait = $task->startWaitForReview($waitId)->getOrThrow($missing);

        if ($task->status === TaskStatus::Started) {
            yield new EndTaskStartWaitCommand($task->id, $wait->id, TaskStartWaitEnd::Started);

            return;
        }

        if ($task->status->hasEnded()) {
            yield new EndTaskStartWaitCommand($task->id, $wait->id, TaskStartWaitEnd::TaskEnded);

            return;
        }

        $wait->review($this->unmetPrerequisiteIdsOf($task));
    }
}
