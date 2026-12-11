<?php

declare(strict_types=1);

namespace Domain\Plans\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Plans\Commands\RemovePlanTask\RemovePlanTaskCommand;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Events\TaskDeleted;

/**
 * Removes a deleted task from every plan that holds it, each plan in its own command, after the deletion commits.
 */
final readonly class RemoveDeletedTask
{
    public function __construct(private CommandBus $commands, private CurrentActor $current) {}

    /**
     * Removes the deleted task from every plan that holds it.
     */
    public function handle(TaskDeleted $event): void
    {
        $actor = $this->current->actor();

        foreach (Plan::query()->holdingTask($event->taskId)->get() as $plan) {
            $this->removeFrom($plan, $event->taskId, $actor);
        }
    }

    /**
     * Removes the task from the plan.
     */
    private function removeFrom(Plan $plan, string $taskId, Actor $actor): void
    {
        $this->commands->dispatch(new RemovePlanTaskCommand($plan->id, $taskId));
    }
}
