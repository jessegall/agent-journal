<?php

declare(strict_types=1);

namespace App\Processes;

use App\Actors\ActorReference;
use App\Assignments\AssignmentRelease;
use App\Assignments\Contracts\AssignmentStorage;
use App\Assignments\Contracts\ResponsibilityWriter;
use App\Assignments\ProvedClaims;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Models\InboxMember;
use App\Processes\Contracts\RunClaims as RunClaimsContract;
use App\Processes\Exceptions\RunClaimRefused;
use App\Records\Models\ClaimAuthorization;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\Assignment;
use App\Support\Data\RecordIdentity;
use App\Support\Lifecycle\AgentLocks;
use PhpOption\Option;

/**
 * Run claims proved by the work's current holder: the actor itself for a direct run, or the actor's membership of the
 * inbox that holds the work for an inbox run.
 */
final readonly class RunClaims implements RunClaimsContract
{
    public function __construct(
        private AssignmentStorage $store,
        private ResponsibilityWriter $responsibilities,
        private ProvedClaims $proved,
        private AgentLocks $agents,
        private AssignmentRelease $release,
    ) {}

    public function take(RecordIdentity $run, RecordIdentity $work, ActorReference $actor): RunClaim
    {
        if ($actor->isAgent()) {
            $agent = $this->agents->lockShared($actor->id);
            $this->release->assertJoinable($agent->projectOwner(), $work);
        }

        $claimant = AssigneeIdentity::ofActorReference($actor);
        $current = $this->store->lockCurrent($run);

        if ($current->isDefined()) {
            $held = $current->get();
            $proof = ClaimAuthorization::findForClaim($held->reference->id);

            if ($proof !== null && $proof->isValidFor($held->holder())) {
                return self::keptFor($run, $held, $proof, $claimant);
            }

            $this->responsibilities->release($run, $held->reference);
        }

        return $this->claim($run, $this->workOf($work, $claimant), $claimant);
    }

    /**
     * The claim the run is held under by proof, kept when the claimant holds it and refused when another does.
     *
     * @throws RunClaimRefused
     */
    private static function keptFor(
        RecordIdentity $run,
        Assignment $held,
        ClaimAuthorization $proof,
        AssigneeIdentity $claimant,
    ): RunClaim {
        if (! $held->holder()->isSameAs($claimant)) {
            throw RunClaimRefused::claimedByAnother($run->id);
        }

        return new RunClaim($held->reference, $proof->sourceIds());
    }

    public function holdersOf(array $runs): array
    {
        if ($runs === []) {
            return [];
        }

        $claims = $this->proved->validClaimsOn($runs[0]->type, array_map(fn (RecordIdentity $run) => $run->id, $runs));

        return array_map(fn (Assignment $claim) => self::claimantOf($claim), $claims);
    }

    public function holderOf(RecordIdentity $run): Option
    {
        return Option::fromValue($this->holdersOf([$run])[$run->id] ?? null);
    }

    public function release(RecordIdentity $run): void
    {
        $current = $this->store->lockCurrent($run);

        if ($current->isDefined()) {
            $this->responsibilities->release($run, $current->get()->reference);
        }
    }

    /**
     * The work's current assignment; work nobody holds is given to the claimant as it starts.
     */
    private function workOf(RecordIdentity $work, AssigneeIdentity $claimant): Assignment
    {
        $current = $this->store->lockCurrent($work);

        if ($current->isDefined()) {
            return $current->get();
        }

        return $this->store->assignIfUnheld($work, $claimant);
    }

    /**
     * @throws RunClaimRefused
     */
    private function claim(RecordIdentity $run, Assignment $work, AssigneeIdentity $claimant): RunClaim
    {
        if ($work->holder()->isSameAs($claimant)) {
            $claim = $this->responsibilities->assign($run, $claimant)->reference;

            $claimAuthorization = ClaimAuthorization::findForDirectRun($claim, $work->reference);

            return new RunClaim($claim, $claimAuthorization->sourceIds());
        }

        if ($work->holder()->type !== Inbox::ASSIGNEE_TYPE) {
            throw RunClaimRefused::notTheHolder($run->id);
        }

        $inboxId = $work->holder()->id;
        $actor = ActorReference::fromStored($claimant->type, $claimant->id);

        $member = InboxMember::findActiveOf(
            $inboxId,
            $actor,
        )->getOrThrow(RunClaimRefused::notTheHolder($run->id));

        $claim = $this->responsibilities->assign($run, $claimant)->reference;
        $proof = ClaimAuthorization::findForInboxRun($claim, $member, $work->reference);

        return new RunClaim($claim, $proof->sourceIds());
    }

    private static function claimantOf(Assignment $claim): ActorReference
    {
        return ActorReference::fromStored($claim->holder()->type, $claim->holder()->id);
    }
}
