<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RemoveTaskDependency;

use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Enums\TaskDependencyChange;
use Domain\Tasks\Exceptions\TaskDependencyRefused;
use Domain\Tasks\Models\TaskDependencyHistory;
use Domain\Tasks\Support\TaskGraphLock;
use Domain\Tasks\Support\TaskDependencyGuard;

final readonly class RemoveTaskDependencyHandler extends TaskCommandHandler
{
    public function __construct(private TaskGraphLock $lock, private TaskDependencyGuard $rules) {}

    /**
     * @throws TaskDependencyRefused
     */
    public function handle(RemoveTaskDependencyCommand $command): void
    {
        [$dependent] = $this->lock->lock($command->dependentTaskId, $command->prerequisiteTaskId);
        $wait = $this->rules->existingToRemove($dependent, $command->prerequisiteTaskId);

        $actor = $command->actor();
        TaskDependencyHistory::create($wait, TaskDependencyChange::Removed, $actor, null, null);
        $wait->remove();
    }
}
