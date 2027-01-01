<?php

declare(strict_types=1);

namespace Domain\Plans\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\Job;
use App\Engine\States\EventDelivery;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Plans\Events\PlanStatusReported;
use Domain\Plans\Resources\PlanResource;

/**
 * Reports a committed plan status to its owner's stack.
 */
final readonly class NotifyPlanStatus implements Job
{
    public function __construct(public PlanResource $plan) {}

    /**
     * Routes the reported status to the owner if there is an agent to receive it.
     */
    public function handle(AgentsApi $agents, CurrentActor $current, EventDelivery $delivery): void
    {
        $causerId = $current->acting()->map(static fn (Actor $actor): string => $actor->actorId());

        foreach ($agents->findMany(AgentFilters::forActors($this->plan->actorId)) as $agent) {
            $event = new PlanStatusReported(
                $this->plan->id,
                $this->plan->mainActorId,
                $agent->actorId,
                $this->plan->status,
                $causerId,
            );

            $delivery->toActor($agent->actorId, $event);
        }
    }
}
