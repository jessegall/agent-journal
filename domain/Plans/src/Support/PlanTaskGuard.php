<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Contracts\TaskContract;
use Domain\Tasks\Contracts\TaskEndGuard;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Contracts\TaskStartGuard;
use Domain\Tasks\Dto\TaskHold;
use Illuminate\Support\Collection;
use Override;

/**
 * Holds the tasks of a plan back until a user approved it: no work on them starts, and an agent marks none of them done
 * that nobody started.
 */
final readonly class PlanTaskGuard implements TaskEndGuard, TaskStartGuard
{
    public function __construct(private TasksApi $tasks) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function holdOf(string $taskId): Option
    {
        return Plan::query()
            ->holdingTask($taskId)
            ->withStatuses(PlanStatus::Draft, PlanStatus::AwaitingApproval)
            ->option()
            ->map(static fn (Plan $plan): TaskHold => new TaskHold(
                __('plans.refused.not_approved', ['number' => $plan->number]),
                new Some(self::approvalPrompt()),
                new Some(__('plans.task_wait.line', ['number' => $plan->number])),
            ));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function endHoldOf(string $taskId, Actor $actor): Option
    {
        if (new UserActorType()->includes($actor) || $this->wasStarted($taskId)) {
            return new None();
        }

        return $this->holdOf($taskId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heldIds(array $taskIds): array
    {
        // The same tasks in one order are one query for a page that asks about them in several places.
        $sortedIds = new Collection($taskIds)->sort()->values()->all();

        $plans = Plan::query()
            ->holdingTask(...$sortedIds)
            ->withStatuses(PlanStatus::Draft, PlanStatus::AwaitingApproval)
            ->with('phaseTasks')
            ->get();

        $inPlans = $plans->flatMap(static fn (Plan $plan): array => $plan->taskIds())->all();

        return array_values(array_intersect($taskIds, $inPlans));
    }

    /**
     * What an agent is told to do about a plan that is not approved.
     */
    private static function approvalPrompt(): string
    {
        return __('plans.prompts.refused.not_approved');
    }

    /**
     * Whether somebody started the task, as with work that began before the task came in the plan.
     */
    private function wasStarted(string $taskId): bool
    {
        return $this->tasks
            ->findById($taskId)
            ->filter(static fn (TaskContract $task): bool => $task->startedAt->isDefined())
            ->isDefined();
    }
}
