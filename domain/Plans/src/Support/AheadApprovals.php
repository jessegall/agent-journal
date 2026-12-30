<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Authorization\Authorize;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\UserActorType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\AgentActorType;
use Domain\Plans\Dto\ApprovedAhead;
use Domain\Plans\Exceptions\PlanRefused;
use Domain\Plans\Models\AheadApproval;
use Domain\Plans\Models\Plan;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Says for which plan and which agent a yes given ahead holds.
 */
final readonly class AheadApprovals
{
    public function __construct(
        private CurrentActor $current,
        private ActorResolver $actors,
        private UserActorType $users,
        private AgentActorType $agents,
        private RecordTypeRegistry $records,
        private Gate $gate,
    ) {}

    /**
     * Uses the yes for a plan that was just written by the agent.
     *
     * @param  ApprovedAhead  $ahead
     * @param  string  $planId
     * @param  string  $agentActorId
     *
     * @throws PlanRefused when the yes does not hold for this plan
     */
    public function claim(ApprovedAhead $ahead, string $planId, string $agentActorId): void
    {
        $approval = $this->find($ahead);

        if ($approval->isWithdrawn()) {
            throw PlanRefused::approvalWithdrawn();
        }

        if (! $this->isStillAUser($approval)) {
            throw PlanRefused::approvalGiverGone();
        }

        if (! $approval->subject()->equals($ahead->subject)) {
            throw PlanRefused::approvalOfAnotherRecord();
        }

        if (! $this->mayWorkOn($agentActorId, $approval->subject())) {
            throw PlanRefused::approvalNotForAgent();
        }

        if (! $approval->claimFor($planId)) {
            throw PlanRefused::approvalUsed();
        }
    }

    /**
     * Refuses a yes that no plan, or another plan, was written with, and one about another record.
     *
     * @param  ApprovedAhead  $ahead
     * @param  Plan  $plan
     *
     * @throws PlanRefused
     */
    public function assertOf(ApprovedAhead $ahead, Plan $plan): void
    {
        $approval = $this->find($ahead);

        if ($approval->plan_id->getOrElse('') !== $plan->id) {
            throw PlanRefused::approvalUsed();
        }

        if (! $approval->subject()->equals($ahead->subject)) {
            throw PlanRefused::approvalOfAnotherRecord();
        }
    }

    /**
     * The yes that approves the plan now: its own, not taken back, of a user who is there, about a record its agent
     * may still work on.
     *
     * @param  string  $approvalId
     * @param  Plan  $plan
     * @return Option<AheadApproval>
     */
    public function standing(string $approvalId, Plan $plan): Option
    {
        foreach (Option::fromValue(AheadApproval::query()->find($approvalId)) as $approval) {
            if (
                $approval->plan_id->getOrElse('') === $plan->id
                && ! $approval->isWithdrawn()
                && $this->isStillAUser($approval)
                && $this->mayWorkOn($plan->actor_id, $approval->subject())
            ) {
                return new Some($approval);
            }
        }

        return new None();
    }

    /**
     * The yes with the id.
     */
    private function find(ApprovedAhead $ahead): AheadApproval
    {
        return Option::fromValue(AheadApproval::query()->find($ahead->approvalId))
            ->getOrThrow(PlanRefused::approvalUnknown());
    }

    /**
     * Whether the user who said yes is still a user.
     */
    private function isStillAUser(AheadApproval $approval): bool
    {
        return $this->users->includesAnyOf([$approval->actor_id]);
    }

    /**
     * Whether the actor is an agent that sees the record and may change it; nobody may for a record without a policy.
     */
    private function mayWorkOn(string $actorId, RecordReference $subject): bool
    {
        $agent = $this->actors->actorOf($actorId);

        if (! $this->agents->includes($agent)) {
            return false;
        }

        $shown = $this->current->actingAs($actorId, fn (): Option => $this->records->findShownRecord($subject));

        foreach ($shown as $record) {
            return $this->gate->getPolicyFor($record) !== null
                && $this->gate->forUser($agent)->allows(Authorize::Update, $record);
        }

        return false;
    }
}
