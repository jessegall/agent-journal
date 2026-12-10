<?php

declare(strict_types=1);

namespace App\Agents\Commands\WatchTurn;

use App\Agents\Commands\EndAgentSessionTurn\EndAgentSessionTurnCommand;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Drivers\Dtos\RunExit;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;

/**
 * Settles this very turn when its container exits, never another: a later turn of the session is its own. A run killed
 * for a restart ends as stopped, not failed.
 */
#[Atomic]
final readonly class WatchTurnHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,

    ) {}

    /**
     * @return Generator<int, EndAgentSessionTurnCommand, mixed, bool>
     */
    public function handle(WatchTurnCommand $command): Generator
    {
        $session = $this->session->resolve();

        $found = $session->turnOf($command->turnId);

        if ($found->isEmpty()) {
            return false;
        }

        $turn = $found->get();

        if ($this->hasNoRunningContainer($turn)) {
            return false;
        }

        $exit = $this->drivers->get($session->driver_key)->exitOf($turn->asResource());

        if ($exit->isEmpty()) {
            $turn->recordWatch();

            return true;
        }

        $turn->exit();

        $run = $exit->get();

        if ($this->hasNoUnexpectedFailure($run, $turn)) {
            yield new EndAgentSessionTurnCommand($session->id, true);

            return false;
        }

        $session->failTurn($run->failure);

        return false;
    }

    private function hasNoRunningContainer(SessionTurn $turn): bool
    {
        return $turn->status !== SessionTurnStatus::Running || $turn->container_id === null;
    }

    private function hasNoUnexpectedFailure(
        RunExit $run,
        SessionTurn $turn,
    ): bool {
        return $run->failure === null || $turn->wasKilled();
    }
}
