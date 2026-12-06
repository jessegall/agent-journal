<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\SkipTaskWait;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Enums\TaskWaitChange;
use Domain\Tasks\Exceptions\TaskWaitRefused;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskWait;
use Domain\Tasks\Models\TaskWaitHistory;
use Domain\Tasks\Resolvers\TaskResolver;
use Domain\Tasks\Resolvers\TaskWaitResolver;
use Domain\Tasks\Support\TaskGraphLock;
use PhpOption\Option;

final readonly class SkipTaskWaitHandler extends TaskCommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private TaskWaitResolver $wait,

        #[Resolver]
        private TaskResolver $task,

        // ----------[ Dependencies ]----------

        private TaskGraphLock $lock,

    ) {}

    /**
     * Skips an unresolved wait of a task that has not ended, with the actor and reason kept in its history.
     *
     * @throws TaskWaitRefused
     */
    public function handle(SkipTaskWaitCommand $command): void
    {
        [$dependent] = $this->lock->lock($command->dependentTaskId, $command->prerequisiteTaskId);

        if ($dependent->status->hasEnded()) {
            throw TaskWaitRefused::dependentEnded($dependent->number, $dependent->status->value);
        }

        $wait = $this->unskippedWait($dependent, $command->prerequisiteTaskId);
        $actor = $command->dispatchedBy();
        $wait->skipWait($actor, $command->reason);
        TaskWaitHistory::create($wait, TaskWaitChange::Skipped, $actor, $command->reason, null);
    }

    /**
     * @throws TaskWaitRefused when the task waits on nothing there, or its wait is already skipped
     */
    private function unskippedWait(Task $dependent, string $prerequisiteTaskId): TaskWait
    {
        $found = $this->wait->between($dependent->id, $prerequisiteTaskId)->optional()->resolve();
        $unskipped = $found->filterNot(static fn (TaskWait $open) => $open->isSkipped());

        if ($unskipped->isEmpty()) {
            $prerequisite = $this->task->numberFor($prerequisiteTaskId)->resolve();

            throw $this->refusal($found, $dependent, $prerequisite);
        }

        return $unskipped->get();
    }

    /**
     * @param  Option<TaskWait>  $wait
     */
    private function refusal(Option $wait, Task $dependent, int $prerequisite): TaskWaitRefused
    {
        if ($wait->isEmpty()) {
            return TaskWaitRefused::noWait($dependent->number, $prerequisite);
        }

        return TaskWaitRefused::alreadySkipped($dependent->number, $prerequisite);
    }
}
