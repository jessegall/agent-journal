<?php

declare(strict_types=1);

namespace App\Agents\Commands\WatchTurn;

use App\Support\Resolver\Attributes\Lock;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Bind;
use PhpOption\Option;

/**
 * Settles this very turn when its container exits, never another: a later turn of the session is its own. A run killed
 * for a restart ends as stopped, not failed.
 */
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

        if ($turn->status !== SessionTurnStatus::Running || $turn->container_id === null) {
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

        if ($run->failure === null || $turn->wasKilled()) {
            $session->endTurn(true);

            return false;
        }

        $session->failTurn($run->failure);

        return false;
    }
}
