<?php

declare(strict_types=1);

namespace App\Sessions\Commands\FinishSessionStop;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\AdvisoryLock;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Project\ProjectService;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionSwitchResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\AgentSessionService;
use App\Sessions\Commands\EndAgentSession\EndAgentSessionCommand;
use App\Sessions\Contracts\SessionRecord;
use App\Sessions\Models\SessionSwitch;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionTokenService;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\SessionScope;
use Generator;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(SessionRecord::class, new SessionScope())]

// ----------[ Class ]----------

#[AtomicChildren('The steps lifted out of AgentSessionService belong to this action.')]
final readonly class FinishSessionStopHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     * @param  SessionTurnResolver<Option<SessionTurn>>  $turn
     * @param  SessionSwitchResolver<Option<SessionSwitch>>  $switch
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private AgentSessionResolver $session,

        #[Resolve(Resolve::OPTIONAL)]
        private SessionTurnResolver $turn,

        #[Resolve(Resolve::OPTIONAL)]
        private SessionSwitchResolver $switch,

        // ----------[ Dependencies ]----------

        private AgentSessionService $sessions,
        private ProjectService $projects,
        private SessionTokenService $tokens,
        private AdvisoryLock $locks,

    ) {}

    /**
     * @return Generator<int, EndAgentSessionCommand, mixed, void>
     */
    public function handle(FinishSessionStopCommand $command): Generator
    {
        $session = $this->session->resolve();
        $agent = $this->lockAgentOf($session);

        if (! $session->isDeparting()) {
            return;
        }

        $this->leaveWork($session);

        yield new EndAgentSessionCommand($session->id);
        $this->revokeToken($session);
        $this->startReplacement($agent, $session);
    }

    /**
     * The session's agent, locked, with the lock on changes of its sessions held.
     */
    private function lockAgentOf(AgentSession $session): Agent
    {
        $agent = AgentResolver::locking()->one($session->agent_id)->resolve();
        $this->locks->lock("agent-change:{$agent->id}", static fn () => null);

        return $agent;
    }

    /**
     * The session's live turn exits and its projects are released.
     */
    private function leaveWork(AgentSession $session): void
    {
        $turn = $this->turn->live()->resolve();
        $turn->forAll(static fn (SessionTurn $live) => $live->exit());
        $this->projects->release($session);
    }

    private function revokeToken(AgentSession $session): void
    {
        if ($session->loadMissing('sessionToken')->sessionToken !== null) {
            $this->tokens->revoke($session);
        }
    }

    private function startReplacement(Agent $agent, AgentSession $session): void
    {
        $found = $this->switch->resolve();

        if ($found->isEmpty()) {
            return;
        }

        $switch = $found->get();

        $switch->delete();

        if (! $agent->isRetired()) {
            $this->sessions->start($agent, $switch->driver, $switch->account_id, $switch->model, $switch->effort);
        }
    }
}
