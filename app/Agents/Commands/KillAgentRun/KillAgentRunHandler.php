<?php

declare(strict_types=1);

namespace App\Agents\Commands\KillAgentRun;

use App\Agents\Models\AgentRestart;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Resolvers\Agents\AgentRestartResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(AgentRestart::class, [
    new IdScope(new EntryValue('command.restartId')),
])]

#[Scoped(SessionTurn::class, [
    new IdScope(new EntryValue('restart.turn_id')),
])]

#[Scoped(AgentSession::class, [
    new IdScope(new EntryValue('restart.session_id')),
])]

// ----------[ Class ]----------

final readonly class KillAgentRunHandler implements CommandHandler
{
    /**
     * @param  AgentRestartResolver<AgentRestart>  $restart
     * @param  SessionTurnResolver<Option<SessionTurn>>  $turn
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private AgentRestartResolver $restart,

        #[ResolvesAs(ModelResolver::OPTION)]
        private SessionTurnResolver $turn,

        #[ResolvesAs(ModelResolver::ONE)]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,

    ) {}

    /**
     * Ends the run of the restart's turn through its session's driver; a restart no longer open, or a turn that ended
     * meanwhile, is left as it is.
     */
    public function handle(KillAgentRunCommand $command): void
    {
        $restart = $this->restart->resolve();
        $live = $this->turn->resolve()->filter(static fn (SessionTurn $turn) => $turn->status->isLive());

        if (! $restart->stage->isOpen() || $live->isEmpty()) {
            return;
        }

        $turn = $live->get();

        $session = $this->session->resolve();
        $this->drivers->get($session->driver_key)->endRun($turn);
        $restart->markKillRequested();
    }
}
