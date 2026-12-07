<?php

declare(strict_types=1);

namespace App\Agents\Commands\KillAgentRun;

use PhpOption\Option;
use App\Agents\Models\Agent;
use App\Resolvers\Agents\AgentResolver;
use App\Agents\Models\AgentRestart;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

final readonly class KillAgentRunHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private AgentResolver $agent,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,

    ) {}

    /**
     * Ends the run of the restart's turn through its session's driver; a restart no longer open, or a turn that ended
     * meanwhile, is left as it is.
     */
    public function handle(KillAgentRunCommand $command): void
    {
        $restart = $this->agent->resolve()->restarts()->findOrFail($command->restartId);
        $turn = Option::fromValue($restart->turn);
        $live = $turn->filter(static fn (SessionTurn $turn) => $turn->status->isLive());

        if (! $restart->stage->isOpen() || $live->isEmpty()) {
            return;
        }

        $turn = $live->get();

        $session = AgentSessionResolver::one($restart->session_id)->resolve();
        $this->drivers->get($session->driver_key)->endRun($turn);
        $restart->markKillRequested();
    }
}
