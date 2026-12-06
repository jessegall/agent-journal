<?php

declare(strict_types=1);

namespace App\Agents\Commands\KillAgentRun;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Resolvers\Agents\AgentRestartResolver;
use App\Resolvers\Sessions\SessionTurnResolver;

final readonly class KillAgentRunHandler implements CommandHandler
{
    public function __construct(private DriverService $drivers) {}

    /**
     * Ends the run of the restart's turn through its session's driver; a restart no longer open, or a turn that ended
     * meanwhile, is left as it is.
     */
    public function handle(KillAgentRunCommand $command): void
    {
        $restart = AgentRestartResolver::all($command->restartId)->locked()->one()->resolve();
        $turn = SessionTurnResolver::ofRequest((string) $restart->turn_id)->optional()->resolve()->getOrElse(null);

        if (! $restart->stage->isOpen() || $turn === null || ! $turn->status->isLive()) {
            return;
        }

        $session = AgentSession::findById($restart->session_id);
        $this->drivers->get($session->driver_key)->endRun($turn);
        $restart->markKillRequested();
    }
}
