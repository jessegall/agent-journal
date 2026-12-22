<?php

declare(strict_types=1);

namespace Domain\Plans\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;

/**
 * Delivers an approval or start notice to the agent the plan belongs to.
 */
final readonly class TellPlanOwner implements Job
{
    public function __construct(public string $planId, public PlanStatus $status) {}

    /**
     * Queues the notice unless the plan changed again or its owner made the change.
     */
    public function handle(AgentsApi $agents, CurrentActor $current): void
    {
        $plans = Plan::query()->whereKey($this->planId)->withStatuses($this->status)->option();
        $causer = $current->acting()->map(static fn (Actor $actor): string => $actor->actorId());

        foreach ($plans as $plan) {
            if ($causer->select($plan->actor_id)->isDefined()) {
                continue;
            }

            $record = RecordReference::of($plan);
            $key = $this->status->is(PlanStatus::Approved) ? 'plans.prompts.approved' : 'plans.prompts.started';
            $line = __($key, ['number' => $plan->number]);

            foreach ($agents->findMany(AgentFilters::forActors($plan->actor_id)) as $agent) {
                $agents->startWith(new RecordNotice($agent->actorId, $record, $line));
            }
        }
    }
}
