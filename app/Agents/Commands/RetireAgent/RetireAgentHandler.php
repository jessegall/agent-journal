<?php

declare(strict_types=1);

namespace App\Agents\Commands\RetireAgent;

use App\Access\Contracts\CurrentAuthorizer;
use App\Actors\ActorReference;
use App\Agents\AgentStopService;
use App\Agents\Enums\AccessType;
use App\Agents\Exceptions\AgentRetirementRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Agents\Policies\AgentPolicy;
use App\Assignments\Contracts\AssignmentStorage;
use App\Assignments\Enums\AssignmentReason;
use App\Assignments\Events\AssignmentsChanged;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Inboxes\Commands\EndActorInboxParticipation\EndActorInboxParticipationCommand;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionSwitchResolver;
use App\Sessions\AgentSessionService;
use App\Sessions\Models\SessionSwitch;
use App\Support\Assign\AssigneeIdentity;
use App\Support\AssignmentResult;
use App\Support\Lifecycle\AgentLockService;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;
use Generator;

/**
 * Retires an agent for good: it ends its sessions, the delegated jobs it gave or works on and its assignments, under
 * the agent's exclusive lifecycle lock, inside the command's transaction.
 */
#[AtomicChildren('Retiring the agent includes leaving its inboxes.')]
final readonly class RetireAgentHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SessionSwitchResolver $switch,

        #[Locked]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private CurrentAuthorizer $authorizer,
        private AgentLockService $lifecycle,
        private AgentStopService $stops,
        private AgentSessionService $sessions,
        private AssignmentStorage $store,

    ) {}

    /**
     * @return Generator<int, EndActorInboxParticipationCommand|AfterCommit, null, AssignmentResult>
     */
    public function handle(RetireAgentCommand $command): Generator
    {
        // The exclusive lifecycle lock comes first, so a start of the same agent waits or is retried as a whole.
        $target = $this->lifecycle->lockExclusive($command->agentId);
        $caller = $command->dispatchedBy();

        if (! $this->retireIfActive($target, $caller)) {
            return new AssignmentResult([], []);
        }

        // Under the lifecycle lock an enrollment of this agent either committed before and ends here, or is refused.
        yield new EndActorInboxParticipationCommand(ActorReference::of($target));

        $released = $this->releaseAssignments($target);

        if ($released->hasChanges()) {
            yield AssignmentsChanged::forChange($caller, AssignmentReason::Retired, $released)->afterCommit();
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
        $sessions = $this->session->withTokensFor($target->id)->many()->resolve();

        // Each session leaves as a stopped one does: its departure first, its container and live turn, then its row.
        foreach ($sessions->filter(fn (AgentSession $session) => $session->isActive()) as $session) {
            $switch = $this->switch->for($session)->optional()->resolve();
            $switch->forAll(static fn (SessionSwitch $pending) => $pending->delete());
            $locked = $this->session->one($session->id)->resolve();
            $this->stops->stop($locked);
        }
    }

    private function retireIfActive(Agent $target, ActorReference $caller): bool
    {
        $this->assertRetirable($caller, $target);

        if ($target->isRetired()) {
            return false;
        }

        $this->sessions->holdChangeLock($target->id);
        $target->retireAt(CarbonImmutable::now());
        $this->endSessionsOf($target);

        return true;
    }

    private function releaseAssignments(Agent $target): AssignmentResult
    {
        $assignee = AssigneeIdentity::of($target);

        return $this->store->releaseAll($assignee);
    }
}
