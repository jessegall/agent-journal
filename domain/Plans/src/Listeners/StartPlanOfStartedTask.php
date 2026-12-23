<?php

declare(strict_types=1);

namespace Domain\Plans\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskUpdated;

/**
 * Starts an approved plan once the first of its tasks is started.
 */
final readonly class StartPlanOfStartedTask
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Starts the approved plans that hold the task, once it is started.
     */
    public function handle(TaskUpdated $event): void
    {
        if ($event->status->isNot(TaskStatus::Started)) {
            return;
        }

        $planIds = Plan::query()->holdingTask($event->taskId)->withStatuses(PlanStatus::Approved)->pluck('id');

        foreach ($planIds as $planId) {
            $this->commands->dispatch(
                new UpdatePlanCommand($planId, UpdatePlanData::fromPlanStatus(PlanStatus::Started)),
            );
        }
    }
}
