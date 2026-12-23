<?php

declare(strict_types=1);

namespace Domain\Plans\States;

use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\State;
use Domain\Core\Agents\AgentActorType;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Events\PlanStatusReported;
use Domain\Plans\Jobs\HandPlanNotice;
use Domain\Plans\Models\Plan;
use Generator;

/**
 * Notifies an agent when another actor approves or starts its plan.
 */
#[State(AgentActorType::class, 'plans.root', isRoot: true)]
final class PlansRootState extends ActorState
{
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
