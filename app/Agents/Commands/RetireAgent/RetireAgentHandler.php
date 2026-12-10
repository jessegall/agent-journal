<?php

declare(strict_types=1);

namespace App\Agents\Commands\RetireAgent;

use App\Actors\ActorReference;
use App\Agents\Commands\RequestAgentSessionDeparture\RequestAgentSessionDepartureCommand;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Assignments\Commands\Support\StoresAssignments;
use App\Assignments\Enums\AssignmentReason;
use App\Assignments\Events\AssignmentsChanged;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Inboxes\Commands\EndActorInboxParticipation\EndActorInboxParticipationCommand;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Assign\AssigneeIdentity;
use App\Support\AssignmentResult;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\AgentScope;
use Carbon\CarbonImmutable;
use Generator;
use Illuminate\Support\Collection;

// ----------[ Scopes ]----------

#[Scoped(AgentSession::class, new AgentScope())]

// ----------[ Attributes ]----------

#[Atomic]

/**
 * Retires an agent for good: it ends its sessions, the delegated jobs it gave or works on and its assignments, under
 * the agent's exclusive lifecycle lock, inside the command's transaction.
 */
final readonly class RetireAgentHandler implements CommandHandler
{
    use InteractsWithBus;
    use StoresAssignments;

    /**
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $sessions
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock, Load('switch', 'sessionToken')]
        private AgentSessionResolver $sessions,

        #[Bind, Lock]
        private AgentResolver $agent,

    ) {}

    /**
     * @return Generator<int, RequestAgentSessionDepartureCommand|EndActorInboxParticipationCommand|AfterCommit, null, AssignmentResult>
     */
    public function handle(RetireAgentCommand $command): Generator
    {
        // The exclusive lifecycle lock comes first, so a start of the same agent waits or is retried as a whole.
        $target = $this->agent->resolve();

        $caller = $command->actor();

        if (! $this->retireIfActive($target)) {
            return new AssignmentResult([], []);
        }

        foreach ($this->activeSessions() as $session) {
            $session->switch?->delete();

            yield new RequestAgentSessionDepartureCommand($session->id);
        }

        // Under the lifecycle lock an enrollment of this agent either committed before and ends here, or is refused.

        yield new EndActorInboxParticipationCommand(ActorReference::of($target));

        $released = $this->releaseAssignments($target);

        if ($released->hasChanges()) {
            yield $this->afterCommit(AssignmentsChanged::forChange($caller, AssignmentReason::Retired, $released));
        }

        return $released;
    }

    /**
     * The agent's active sessions, which leave as a stopped one does: each pending switch goes, then its departure is
     * requested.
     *
     * @return Collection<int, AgentSession>
     */
    private function activeSessions(): Collection
    {
        return $this->sessions->resolve()->filter(fn (AgentSession $session) => $session->isActive());
    }

    private function retireIfActive(Agent $target): bool
    {
        if ($target->isRetired()) {
            return false;
        }

        $target->retireAt(CarbonImmutable::now());

        return true;
    }

    private function releaseAssignments(Agent $target): AssignmentResult
    {
        $assignee = AssigneeIdentity::of($target);

        return $this->releaseAllAssignments($assignee);
    }
}
