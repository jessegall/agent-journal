<?php

declare(strict_types=1);

namespace App\Agents\Commands\WatchTurn;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Resolvers\Agents\AgentRestartResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;

/**
 * Settles this very turn when its container exits, never another: a later turn of the session is its own. A run killed
 * for a restart ends as stopped, not failed.
 */
final readonly class WatchTurnHandler implements CommandHandler
{
    /**
     * @param  SessionTurnResolver<Option<SessionTurn>>  $turn
     * @param  AgentSessionResolver<AgentSession>  $session
     * @param  AgentSessionResolver<AgentSession>  $latestSession
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::OPTION), Bind('turnId')]
        private SessionTurnResolver $turn,

        #[Resolver]
        private AgentRestartResolver $restart,

        #[ResolvesAs(ModelResolver::ONE), Bind('turn.session_id')]
        private AgentSessionResolver $session,

        #[ResolvesAs(ModelResolver::ONE), Bind('turn.session_id')]
        private AgentSessionResolver $latestSession,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,

    ) {}

    public function handle(WatchTurnCommand $command): bool
    {
        $found = $this->turn->resolve();

        if ($found->isEmpty()) {
            return false;
        }

        $turn = $found->get();

        if ($turn->status !== SessionTurnStatus::Running || $turn->container_id === null) {
            return false;
        }

        $session = $this->session->resolve();

        return $this->watch($turn, $session);
    }

    private function watch(SessionTurn $turn, AgentSession $session): bool
    {
        $exit = $this->drivers->get($session->driver_key)->exitOf($turn);

        if ($exit->isEmpty()) {
            $turn->recordWatch();

            return true;
        }

        $turn->exit();
        $run = $exit->get();

        if ($run->failure === null || $this->restart->isKilledTurn($turn->id)->resolve()) {
            $this->latestSession->resolve()->endTurn(true);

            return false;
        }

        $this->latestSession->resolve()->failTurn($run->failure);

        return false;
    }
}
