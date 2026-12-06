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
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(SessionTurn::class, [
    new IdScope(new EntryValue('command.turnId')),
])]

// ----------[ Class ]----------

/**
 * Settles this very turn when its container exits, never another: a later turn of the session is its own. A run killed
 * for a restart ends as stopped, not failed.
 */
final readonly class WatchTurnHandler implements CommandHandler
{
    /**
     * @param  SessionTurnResolver<Option<SessionTurn>>  $turn
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::OPTION)]
        private SessionTurnResolver $turn,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,
        #[Resolver]
        private AgentRestartResolver $agentRestartResolver,
        #[Resolver]
        private AgentSessionResolver $agentSessionResolver,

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

        $session = $this->agentSessionResolver->one($turn->session_id)->resolve();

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

        if ($run->failure === null || $this->agentRestartResolver->isKilledTurn($turn->id)->resolve()) {
            $this->agentSessionResolver->one($turn->session_id)->resolve()->endTurn(true);

            return false;
        }

        $this->agentSessionResolver->one($turn->session_id)->resolve()->failTurn($run->failure);

        return false;
    }
}
