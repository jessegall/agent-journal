<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Domain\Plans\States\PlansRootState;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\TaskFilters;
use Illuminate\Support\Collection;

/**
 * Finds the one plan an agent works on now.
 */
final readonly class WorkedPlanReader
{
    public function __construct(private TasksApi $tasks, private KnownFrameReader $frames) {}

    /**
     * The started plan the agent has in focus, whoever made it. Without one, the started plan it still has a task of,
     * or else one it made itself; none for an agent without any.
     *
     * @param  Actor  $actor
     * @return Option<Plan>
     */
    public function planOf(Actor $actor): Option
    {
        $started = Plan::query()->withStatuses(PlanStatus::Started)->latest('updated_at')->get();
        $worked = Option::fromValue($started->whereIn('id', [...$this->focusedIdOf($actor)])->first());

        // The tasks of every plan are read only for an agent that has none in focus.
        if ($worked->isEmpty()) {
            $worked = $this->planWithTaskOf($actor, $started);
        }

        return $worked->orElse(Option::fromValue($started->firstWhere('actor_id', $actor->actorId())));
    }

    /**
     * The plan the state of the agent keeps; none for one that has no state yet.
     *
     * @param  Actor  $actor
     * @return Option<string>
     */
    private function focusedIdOf(Actor $actor): Option
    {
        foreach ($this->frames->statesLike($actor, PlansRootState::class) as $state) {
            if ($state instanceof PlansRootState) {
                return $state->focusedPlanId;
            }
        }

        return new None();
    }

    /**
     * The first of the plans with a task the agent still has to end.
     *
     * @param  Actor  $actor
     * @param  Collection<int, Plan>  $plans
     * @return Option<Plan>
     */
    private function planWithTaskOf(Actor $actor, Collection $plans): Option
    {
        if ($plans->isEmpty()) {
            return new None();
        }

        // A plan holds many tasks and an agent few, so the plans are asked for those of the agent.
        $held = $this->tasks->findMany(TaskFilters::heldBy($actor->actorId())->notEnded());

        $planIds = Plan::query()
            ->withStatuses(PlanStatus::Started)
            ->holdingTask(...$held->pluck('id')->values()->all())
            ->pluck('id')
            ->all();

        return Option::fromValue($plans->whereIn('id', $planIds)->first());
    }
}
