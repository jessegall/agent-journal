<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RemoveTaskDependency;

use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Enums\TaskDependencyChange;
use Domain\Tasks\Exceptions\TaskDependencyRefused;
use Domain\Tasks\Support\TaskDependencyGuard;
use Domain\Tasks\Support\TaskGraphLock;

final readonly class RemoveTaskDependencyHandler extends TaskCommandHandler
{
    public function __construct(private TaskGraphLock $lock, private TaskDependencyGuard $rules) {}

    /**
     * @throws TaskDependencyRefused
     */
    public function handle(RemoveTaskDependencyCommand $command): void
    {
        $prerequisiteTaskId = $command->prerequisiteTaskId;

        [$dependent] = $this->lock->lock($command->dependentTaskId, $prerequisiteTaskId);
        $wait = $this->rules->existingToRemove($dependent, $prerequisiteTaskId);

        $actor = $command->actor();

        $wait->createTaskDependencyHistory(TaskDependencyChange::Removed, $actor, null, null);
        $dependent->deleteTaskDependency($wait->id);
    }
}
