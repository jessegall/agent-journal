<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RemoveTaskDependency;

use App\Bus\Contracts\AdvisoryLock;
use Domain\Tasks\Commands\Support\GuardsTaskDependencies;
use Domain\Tasks\Commands\Support\LocksTaskGraph;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Enums\TaskDependencyChange;
use Domain\Tasks\Exceptions\TaskDependencyRefused;
use Illuminate\Contracts\Auth\Access\Gate;

final readonly class RemoveTaskDependencyHandler extends TaskCommandHandler
{
    use GuardsTaskDependencies;
    use LocksTaskGraph;

    public function __construct(private AdvisoryLock $advisoryLock, private Gate $gate) {}

    /**
     * @throws TaskDependencyRefused
     */
    public function handle(RemoveTaskDependencyCommand $command): void
    {
        $prerequisiteTaskId = $command->prerequisiteTaskId;

        [$dependent] = $this->lockTaskPair($command->dependentTaskId, $prerequisiteTaskId);
        $wait = $this->removableWait($dependent, $prerequisiteTaskId);

        $actor = $command->actor();

        $wait->createTaskDependencyHistory(TaskDependencyChange::Removed, $actor, null, null);
        $dependent->deleteTaskDependency($wait->id);
    }
}
