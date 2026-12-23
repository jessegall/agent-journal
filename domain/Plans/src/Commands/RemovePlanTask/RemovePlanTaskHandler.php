<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\RemovePlanTask;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\PlanTaskStarts;
use Domain\Tasks\Contracts\TaskContract;

#[Handles(RemovePlanTaskCommand::class)]
final readonly class RemovePlanTaskHandler extends CommandHandler
{
    public function __construct(private PlanTaskStarts $starts) {}

    /**
     * Removes the task from the plan, where it waits when nobody approved the plan.
     */
    public function handle(Plan $plan, TaskContract $task): Plan
    {
        $plan->removeTask($task);

        $this->starts->leaveToChoice($plan->status, [$task->id]);

        return $plan;
    }
}
