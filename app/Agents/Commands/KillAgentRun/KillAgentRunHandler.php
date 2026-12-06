<?php

declare(strict_types=1);

namespace App\Agents\Commands\KillAgentRun;

use App\Agents\Models\AgentRestart;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Resolvers\Agents\AgentRestartResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use PhpOption\Option;

final readonly class KillAgentRunHandler implements CommandHandler
{
    public function __construct(
        private DriverService $drivers,
        #[Locked]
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
        $restart = $this->agentRestartResolver->oneById($command->restartId)->resolve();
        $live = $this->liveTurnOf($restart);

        if (! $restart->stage->isOpen() || $live->isEmpty()) {
            return;
        }

        $turn = $live->get();

        $session = $this->agentSessionResolver->oneById($restart->session_id)->resolve();
        $this->drivers->get($session->driver_key)->endRun($turn);
        $restart->markKillRequested();
    }

    /**
     * The turn the restart waits on, while it is still live.
     *
     * @return Option<SessionTurn>
     */
    private function liveTurnOf(AgentRestart $restart): Option
    {
        $found = $this->sessionTurnResolver->optionalById((string) $restart->turn_id)->resolve();

        return $found->filter(static fn (SessionTurn $turn) => $turn->status->isLive());
    }
}
