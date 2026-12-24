<?php

declare(strict_types=1);

namespace Domain\Plans\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Events\PlanTaskRemoved;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Events\TaskDeleted;
use Domain\Tasks\Events\TaskEnded;

/**
 * Completes a started plan once the last of its tasks is done.
 */
final readonly class CompleteFinishedPlan
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Completes the started plans that have no work left. A deleted task leaves no trace in its plan, so then every
     * started plan is looked at.
     */
    public function handle(TaskEnded|TaskDeleted|PlanTaskRemoved $event): void
    {
        $started = Plan::query()->withStatuses(PlanStatus::Started);

        $plans = match (true) {
            $event instanceof PlanTaskRemoved => $started->whereKey($event->planId),
            $event instanceof TaskEnded => $started->holdingTask($event->taskId),
            $event instanceof TaskDeleted => $started,
        };

        foreach ($plans->get() as $plan) {
            if (! $plan->isDone()) {
                continue;
            }

            $data = UpdatePlanData::fromPlanStatus(PlanStatus::Completed);

            $this->commands->dispatch(new UpdatePlanCommand($plan->id, $data));
        }
    }
}
