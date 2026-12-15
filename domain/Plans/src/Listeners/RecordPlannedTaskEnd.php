<?php

declare(strict_types=1);

namespace Domain\Plans\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Plans\Commands\UpdatePlanTask\UpdatePlanTaskCommand;
use Domain\Plans\Data\UpdatePlanTaskData;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Events\TaskUpdated;

/**
 * Keeps in every plan that holds a task whether the task has ended.
 */
final readonly class RecordPlannedTaskEnd
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Records the task's end in each plan that holds it.
     */
    public function handle(TaskUpdated $event): void
    {
        $data = UpdatePlanTaskData::from(['isEnded' => $event->hasEnded]);

        foreach (Plan::query()->holdingTask($event->taskId)->get() as $plan) {
            $this->commands->dispatch(new UpdatePlanTaskCommand($plan->id, $event->taskId, $data));
        }
    }
}
