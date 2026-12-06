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

final readonly class SkipTaskWaitHandler extends TaskCommandHandler
{
    public function __construct(
        private TaskGraphLock $lock,
        #[Resolver]
        private TaskWaitResolver $taskWaitResolver,
        #[Resolver]
        private TaskResolver $taskResolver,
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

        $wait = $this->taskWaitResolver->between($dependent->id, $command->prerequisiteTaskId)->optional()->resolve()->getOrElse(null);

        if ($wait === null || $wait->isSkipped()) {
            $prerequisite = $this->taskResolver->numberOf($command->prerequisiteTaskId)->resolve();

            throw $this->refusal($wait, $dependent, $prerequisite);
        }

        $actor = $command->dispatchedBy();
        $wait->skipWait($actor, $command->reason);
        TaskWaitHistory::create($wait, TaskWaitChange::Skipped, $actor, $command->reason, null);
    }

    private function refusal(TaskWait|null $wait, Task $dependent, int $prerequisite): TaskWaitRefused
    {
        if ($wait === null) {
            return TaskWaitRefused::noWait($dependent->number, $prerequisite);
        }

        return TaskWaitRefused::alreadySkipped($dependent->number, $prerequisite);
    }
}
