<?php

declare(strict_types=1);

namespace App\Agents\Commands\WatchTurn;

use App\Agents\Models\AgentSession;
use App\Bus\Attributes\RunContext;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
use App\Drivers\DriverService;
use App\Drivers\Dtos\RunExit;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

/**
 * Settles this very turn when its container exits, never another: a later turn of the session is its own. A run killed
 * for a restart ends as stopped, not failed.
 */
#[RunContext(CommandEntry::DriverWorker, 'turn watch')]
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

    public function handle(WatchTurnCommand $command): bool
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

        if ($this->hasNoUnexpectedFailure($run, $turn)) {
            $session->endTurn(true);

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
