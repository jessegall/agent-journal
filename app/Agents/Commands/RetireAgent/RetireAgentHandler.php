<?php

declare(strict_types=1);

namespace App\Agents\Commands\RetireAgent;

use App\Access\Contracts\CurrentAuthorizer;
use App\Agents\AgentStopService;
use App\Agents\Data\SubagentOutcome;
use App\Agents\Enums\AccessType;
use App\Agents\Exceptions\AgentRetirementRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Agents\Policies\AgentPolicy;
use App\Agents\SubagentDrainService;
use App\Assignments\Contracts\AssignmentStorage;
use App\Assignments\Enums\AssignmentReason;
use App\Assignments\Events\AssignmentsChanged;
use App\Bus\Answers\AfterCommit;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Contracts\InboxParticipationEnding;
use App\Support\ActorReference;
use App\Support\Assign\AssigneeIdentity;
use App\Support\AssignmentResult;
use App\Support\Lifecycle\AgentLocks;
use Carbon\CarbonImmutable;
use Generator;

/**
 * Retires an agent for good: it ends its sessions, the delegated jobs it gave or works on and its assignments, under
 * the agent's exclusive lifecycle lock, inside the command's transaction.
 */
final readonly class RetireAgentHandler implements CommandHandler
{
    public function __construct(
        private CurrentAuthorizer $authorizer,
        private AgentLocks $lifecycle,
        private AgentStopService $stops,
        private AssignmentStorage $store,
        private InboxParticipationEnding $inboxes,
        private SubagentDrainService $drain,
    ) {}

    /**
     * @return Generator<int, AfterCommit, null, AssignmentResult>
     */
    public function handle(RetireAgentCommand $command): Generator
    {
        // The exclusive lifecycle lock comes first, so a start of the same agent waits or is retried as a whole.
        $target = $this->lifecycle->lockExclusive($command->agentId);
        $caller = $command->dispatchedBy();
        $this->assertRetirable($caller, $target);

        if ($target->isRetired()) {
            return new AssignmentResult([], []);
        }

        $target->retireAt(CarbonImmutable::now());
        $this->drain->endOpenOfAgent($target->id, SubagentOutcome::failed('An agent of the job was retired.'));
        $this->endSessionsOf($target);
        // Under the lifecycle lock an enrollment of this agent either committed before and ends here, or is refused.
        $this->inboxes->endForRetirement(ActorReference::of($target));

        $assignee = AssigneeIdentity::of($target);

        $released = $this->store->releaseAll($assignee);

        if ($released->hasChanges()) {
            yield new AfterCommit(AssignmentsChanged::forChange($caller, AssignmentReason::Retired, $released));
        }

        return $released;
    }

    /**
     * Nobody retires itself, whatever its grants; retiring another agent needs the grant, before anything ends.
     */
    private function assertRetirable(ActorReference $caller, Agent $target): void
    {
        if ($caller->isSameAs(ActorReference::of($target))) {
            throw AgentRetirementRefused::forCaller($caller, $target->id);
        }

        $this->authorizer->authorize(AgentPolicy::class, Agent::class, AccessType::Delete);
    }

    private function endSessionsOf(Agent $target): void
    {
        $sessions = AgentSession::query()
            ->ofAgent($target->id)
            ->withSessionToken()
            ->get();

        // Each session leaves as a stopped one does: its departure first, its container and live turn, then its row.
        foreach ($sessions->filter(fn (AgentSession $session) => $session->isActive()) as $session) {
            $this->stops->stop($session);
        }
    }
}
