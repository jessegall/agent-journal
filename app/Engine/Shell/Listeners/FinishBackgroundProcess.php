<?php

declare(strict_types=1);

namespace App\Engine\Shell\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Events\ShellSegmentStopped;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessSupervisor;

/**
 * Finishes a background process once it reported its end.
 */
final readonly class FinishBackgroundProcess
{
    public function __construct(
        private DriverRegistry $drivers,
        private CommandBus $commands,
        private ProcessSupervisor $supervisor,
    ) {}

    /**
     * Finishes the process with the end of its output and its exit code. For a segment of a shell line it does nothing,
     * unless the line was asked to end and this was the last of it.
     */
    public function handle(ShellSegmentStopped $stopped): void
    {
        $running = Process::query()->runningInBackground()->whereKey($stopped->segmentId)->option();

        foreach ($running as $process) {
            $launcher = $this->drivers->processLauncherFor($process->processDriver());
            $output = $launcher->outputOf($process->machineActorId(), $process->id);

            $memory = $launcher->usedMemoryOf($process->machineActorId(), $process->id);

            $data = FinishProcessData::new($stopped->exitCode, $output, $memory);

            $this->commands->dispatch(new FinishProcessCommand($process->id, $data));
        }

        $this->supervisor->superviseStopOf($stopped->segmentId);
    }
}
