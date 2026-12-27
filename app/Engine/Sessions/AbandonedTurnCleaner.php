<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Sessions\Commands\CutOffDriverRun\CutOffDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Carbon\CarbonInterface;

/**
 * Ends the turns whose worker died, so no page shows an agent at work that is not, and stops the agent's container, where
 * the driver would work on with nobody to follow it. Each counts as cut off, so its agent goes on by itself.
 */
final readonly class AbandonedTurnCleaner
{
    /**
     * How old a turn is at least before it is looked at, as its worker opens it just after it took the agent's lock.
     */
    private const int SECONDS_OLD = 30;

    public function __construct(
        private TurnLock $lock,
        private DriverLauncher $launcher,
        private CommandBus $commands,
    ) {}

    /**
     * Ends each open turn of an agent whose lock no worker holds, holding that lock itself meanwhile, and stops its
     * container when its driver works in one.
     */
    public function __invoke(): void
    {
        $started = now()->subSeconds(self::SECONDS_OLD);

        foreach (DriverRun::query()->openTurnsStartedBefore($started)->inParts() as $run) {
            if (! $this->lock->hasTaken($run->actor_id)) {
                continue;
            }

            try {
                $this->endIfStillAbandoned($run->id, $started);
            } finally {
                $this->lock->release($run->actor_id);
            }
        }
    }

    /**
     * Ends the run once more found abandoned while the agent's turn lock is held, so no new turn can start in between.
     */
    private function endIfStillAbandoned(string $runId, CarbonInterface $started): void
    {
        foreach (DriverRun::query()->openTurnsStartedBefore($started)->whereKey($runId)->option() as $run) {
            if ($run->worksInAgentContainer()) {
                $this->launcher->stopAgentContainer($run->actor_id);
            }

            $this->commands->dispatch(new CutOffDriverRunCommand($run->actor_id, $run->id));
        }
    }
}
