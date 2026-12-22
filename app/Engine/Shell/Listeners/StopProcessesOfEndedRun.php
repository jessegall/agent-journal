<?php

declare(strict_types=1);

namespace App\Engine\Shell\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\UnreportedShellCallFinisher;

/**
 * Releases the running slots and cancels queued work when its terminal run ends.
 */
final readonly class StopProcessesOfEndedRun
{
    public function __construct(private CommandBus $commands, private UnreportedShellCallFinisher $unreported) {}

    /**
     * Cancels queued work first so ending the running work cannot start it, and finishes the shell calls whose end a
     * killed driver never reported.
     */
    public function handle(DriverRunEnded $ended): void
    {
        $processes = Process::query()->forRun($ended->runId, $ended->actorId)->pendingInBackground()->oldest('status')->get();

        foreach ($processes as $process) {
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
    }
}
