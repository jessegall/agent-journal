<?php

declare(strict_types=1);

namespace App\Agents\Commands\KillAgentRun;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentRestart;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use PhpOption\Option;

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
        $agent = $this->agent->resolve();

        $restart = $agent->getAgentRestart($command->restartId);
        $live = $this->liveTurn($restart);

        if ($this->hasNoOpenRun($restart, $live)) {
            return;
        }

        $turn = $live->get();

        $this->requestKill($restart, $turn);
    }

    private function requestKill(AgentRestart $restart, SessionTurn $turn): void
    {
        $session = AgentSessionResolver::one($restart->session_id)->resolve();
        $this->drivers->get($session->driver_key)->endRun($turn);
        $restart->markKillRequested();
    }

    /** @return Option<SessionTurn> */
    private function liveTurn(AgentRestart $restart): Option
    {
        $turn = Option::fromValue($restart->turn);

        return $turn->filter(static fn (SessionTurn $turn) => $turn->status->isLive());
    }

    /** @param  \PhpOption\Option<*>  $live */
    private function hasNoOpenRun(\App\Agents\Models\AgentRestart $restart, \PhpOption\Option $live): bool
    {
        return ! $restart->stage->isOpen() || $live->isEmpty();
    }
}
