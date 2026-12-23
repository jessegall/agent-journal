<?php

declare(strict_types=1);

namespace Domain\Plans\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Events\PlanStatusReported;
use Domain\Plans\Models\Plan;

/**
 * Reports a committed plan status to its owner's stack.
 */
final readonly class NotifyPlanStatus implements Job
{
    public function __construct(public string $planId, public PlanStatus $status) {}

    /**
     * Routes the reported status to the owner if there is an agent to receive it.
     */
    public function handle(AgentsApi $agents, CurrentActor $current, CommandBus $commands): void
    {
        $plans = Plan::findById($this->planId);
        $causerId = $current->acting()->map(static fn (Actor $actor): string => $actor->actorId());

        foreach ($plans as $plan) {
            foreach ($agents->findMany(AgentFilters::forActors($plan->actor_id)) as $agent) {
                $event = new PlanStatusReported($plan->id, $agent->actorId, $this->status, $causerId);

                $commands->dispatch(new PushRootStatesCommand($agent->actorId));
                $commands->dispatch(new ListenEventCommand($agent->actorId, $event));
            }
        }
    }
}
