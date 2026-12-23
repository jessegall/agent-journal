<?php

declare(strict_types=1);

namespace App\Engine\Shell\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\MovedCommandChecker;
use App\Engine\Shell\UnreportedShellCallFinisher;
use Illuminate\Database\Eloquent\Collection;

/**
 * Releases the running slots and cancels queued work when its terminal run ends.
 */
final readonly class StopProcessesOfEndedRun
{
    public function __construct(
        private CommandBus $commands,
        private UnreportedShellCallFinisher $unreported,
        private MovedCommandChecker $moved,
    ) {}

    /**
     * Stops what ends with the run, queued work first so ending the running work cannot start it, and finishes the shell
     * calls whose end a killed driver never reported and the commands in its background of which nothing runs.
     */
    public function handle(DriverRunEnded $ended): void
    {
        foreach ($this->endedProcessesOf($ended) as $process) {
            if ($process->worksInAgentContainer()) {
                continue;
            }

            try {
                $this->commands->dispatch(new StopProcessCommand($process->id));
            } catch (ProcessRefused) {
                continue;
            }
        }

        $this->unreported->finishAllOf($ended->runId);
        $this->moved->checkAllOf($ended->runId);
    }

    /**
     * The background work that ends with the run: none while a subagent goes on in a next run, and of one on the user's
     * own machine also what its earlier turns left.
     *
     * @return Collection<int, Process>
     */
    private function endedProcessesOf(DriverRunEnded $ended): Collection
    {
        $run = DriverRun::query()->findOrFail($ended->runId);

        if ($run->goesOnInNextRun()) {
            return new Collection();
        }

        $pending = Process::query()->pendingInBackground()->oldest('status');

        if ($run->isTurnOnUserMachine()) {
            return $pending->forActor($ended->actorId)->get();
        }

        return $pending->forRun($ended->runId, $ended->actorId)->get();
    }
}
