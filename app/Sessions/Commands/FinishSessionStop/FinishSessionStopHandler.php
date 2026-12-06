<?php

declare(strict_types=1);

namespace App\Sessions\Commands\FinishSessionStop;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Project\ProjectService;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionSwitchResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\AgentSessionService;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionTokenService;
use App\Support\Lifecycle\AgentLockService;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;

final readonly class FinishSessionStopHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private AgentSessionResolver $session,

        #[Resolver]
        private SessionTurnResolver $turn,

        #[Resolver]
        private SessionSwitchResolver $switch,

        // ----------[ Dependencies ]----------

        private AgentLockService $lifecycle,
        private AgentSessionService $sessions,
        private ProjectService $projects,
        private SessionTokenService $tokens,

    ) {}

    public function handle(FinishSessionStopCommand $command): void
    {
        $subject = $this->session->one($command->sessionId)->resolve();
        $agent = $this->lifecycle->lockExclusive($subject->agent_id);
        $this->sessions->holdChangeLock($agent->id);
        $session = $this->session->one($subject->id)->resolve();

        if (! $session->isDeparting()) {
            return;
        }

        $this->finishDeparture($session);

        $this->startReplacement($agent, $session);
    }

    private function finishDeparture(AgentSession $session): void
    {
        $turn = $this->turn->liveFor($session->id)->optional()->resolve();
        $turn->forAll(static fn (SessionTurn $live) => $live->exit());
        $this->projects->release($session);
        $this->sessions->end($session);

        if ($session->loadMissing('sessionToken')->sessionToken !== null) {
            $this->tokens->revoke($session);
        }
    }

    private function startReplacement(Agent $agent, AgentSession $session): void
    {
        $found = $this->switch->for($session)->optional()->resolve();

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
