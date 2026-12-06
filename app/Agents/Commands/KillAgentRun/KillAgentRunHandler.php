<?php

declare(strict_types=1);

namespace App\Agents\Commands\KillAgentRun;

use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Resolvers\Agents\AgentRestartResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Support\Resolver\Attributes\Resolver;

final readonly class KillAgentRunHandler implements CommandHandler
{
    public function __construct(
        private DriverService $drivers,
        #[Resolver(lock: true)]
        private AgentRestartResolver $agentRestartResolver,
        #[Resolver]
        private SessionTurnResolver $sessionTurnResolver,
        #[Resolver]
        private AgentSessionResolver $agentSessionResolver,
    ) {}

    /**
     * Ends the run of the restart's turn through its session's driver; a restart no longer open, or a turn that ended
     * meanwhile, is left as it is.
     */
    public function handle(KillAgentRunCommand $command): void
    {
        $restart = $this->agentRestartResolver->all($command->restartId)->one()->resolve();
        $turn = $this->sessionTurnResolver->ofRequest((string) $restart->turn_id)->optional()->resolve()->getOrElse(null);

        if (! $restart->stage->isOpen() || $turn === null || ! $turn->status->isLive()) {
            return;
        }

        $session = $this->agentSessionResolver->oneById($restart->session_id)->resolve();
        $this->drivers->get($session->driver_key)->endRun($turn);
        $restart->markKillRequested();
    }
}
