<?php

declare(strict_types=1);

namespace Domain\Plans\States;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\State;
use Domain\Core\Agents\AgentActorType;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Events\PlanStatusReported;
use Domain\Plans\Jobs\HandPlanNotice;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskUpdated;
use Generator;

/**
 * Keeps which plan the agent has in focus, and notifies it when another actor approves or starts its plan.
 */
#[State(AgentActorType::class, 'plans.root', isRoot: true)]
final class PlansRootState extends ActorState
{
    /**
     * The plan of the task the agent started last that stood in one, whoever made the plan; none before it started any.
     *
     * @var Option<string>
     */
    public Option $focusedPlanId;

    /**
     * Puts the plan of a task the agent works on in focus. A task outside every plan leaves the focus where it is.
     *
     * @param  TaskUpdated  $event
     * @return list<never>
     */
    #[ForActor('holderId')]
    public function onTaskUpdated(TaskUpdated $event): array
    {
        if ($event->status->isNot(TaskStatus::Started) || $event->holderId->select($this->actorId)->isEmpty()) {
            return [];
        }

        foreach (Plan::query()->holdingTask($event->taskId)->underway()->option() as $plan) {
            $this->focusedPlanId = new Some($plan->id);
        }

        return [];
    }

    /**
     * Delivers a notice if the reported plan status is still current.
     *
     * @param  PlanStatusReported  $event
     * @return Generator<mixed, HandPlanNotice>
     */
    #[ForActor('ownerId')]
    public function onPlanStatusReported(PlanStatusReported $event): Generator
    {
        if ($event->ownerId !== $this->actorId || $event->causerId->select($this->actorId)->isDefined()) {
            return;
        }

        $plans = Plan::query()->whereKey($event->planId)->withStatuses($event->status)->option();
        $prompt = $event->status->is(PlanStatus::Approved) ? 'plans.prompts.approved' : 'plans.prompts.started';

        foreach ($plans as $plan) {
            $line = __($prompt, ['number' => $plan->number]);

            yield new HandPlanNotice($this->actorId, $plan->id, $line);
        }
    }
}
