<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Ids;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\States\Contracts\CurrentWalk;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Domain\Plans\States\PlansRootState;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\TaskFilters;

/**
 * Finds the one plan an agent works on now.
 */
final readonly class WorkedPlanReader
{
    public function __construct(
        private TasksApi $tasks,
        private KnownFrameReader $frames,
        private CurrentWalk $walk,
    ) {}

    /**
     * The started plan the agent has in focus, whoever made it. Without one, the started plan it still has a task of,
     * or else one it made itself; none for an agent without any.
     *
     * @param  Actor  $actor
     * @return Option<Plan>
     */
    public function planOf(Actor $actor): Option
    {
        return $this->walk->remember("worked-plan:{$actor->actorId()}", fn (): Option => $this->readPlanOf($actor));
    }

    /**
     * The plan the agent works on, as it stands now. Each next one is looked for only when the one before is not there.
     *
     * @param  Actor  $actor
     * @return Option<Plan>
     */
    private function readPlanOf(Actor $actor): Option
    {
        $worked = $this->focusedIdOf($actor)
            ->flatMap(static fn (string $planId): Option => self::startedPlans()->whereKey($planId)->option());

        if ($worked->isEmpty()) {
            $worked = $this->planWithTaskOf($actor);
        }

        if ($worked->isEmpty()) {
            $worked = self::startedPlans()->forActor($actor)->option();
        }

        return $worked;
    }

    /**
     * The plans that are worked on, the one changed last first.
     *
     * @return ModelQuery<Plan>
     */
    private static function startedPlans(): ModelQuery
    {
        return Plan::query()->withStatuses(PlanStatus::Started)->latest('updated_at');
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
     * The started plan with a task the agent still has to end.
     *
     * @param  Actor  $actor
     * @return Option<Plan>
     */
    private function planWithTaskOf(Actor $actor): Option
    {
        // A plan holds many tasks and an agent few, so the plans are asked for those of the agent.
        $heldIds = $this->tasks->findMany(TaskFilters::heldBy($actor->actorId())->notEnded(), new Ids());

        if ($heldIds === []) {
            return new None();
        }

        return self::startedPlans()->holdingTask(...$heldIds)->option();
    }
}
