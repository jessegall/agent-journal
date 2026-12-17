<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Ends the turns whose worker died, so no page shows an agent at work that is not, and stops the agent's container, where
 * the program would work on with nobody to follow it.
 */
final readonly class AbandonedTurnCleaner
{
    /**
     * How old a turn is at least before it is looked at, as its worker opens it just after it took the agent's lock.
     */
    private const int SECONDS_OLD = 30;

    public function __construct(
        private TurnLock $lock,
        private ProgramLauncher $launcher,
        private CommandBus $commands,
    ) {}

    /**
     * Ends each open turn of an agent whose lock no worker holds, and stops its container when its driver works in one.
     */
    public function __invoke(): void
    {
        $started = now()->subSeconds(self::SECONDS_OLD);

        foreach (DriverRun::query()->openTurnsStartedBefore($started)->lazy() as $run) {
            if ($this->lock->isTaken($run->actor_id)) {
                continue;
            }

            if ($run->driver::worksInAgentContainer()) {
                $this->launcher->stopAgentContainer($run->actor_id);
            }

            $this->commands->dispatch(new EndDriverRunCommand($run->id));
        }
    }
}
