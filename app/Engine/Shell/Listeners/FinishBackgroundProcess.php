<?php

declare(strict_types=1);

namespace App\Engine\Shell\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Events\ShellSegmentStopped;
use App\Engine\Shell\Models\Process;

/**
 * Finishes a background process once it reported its end.
 */
final readonly class FinishBackgroundProcess
{
    public function __construct(private DriverRegistry $drivers, private CommandBus $commands) {}

    /**
     * Finishes the process with the end of its output and its exit code; nothing for a command of a shell line.
     */
    public function handle(ShellSegmentStopped $stopped): void
    {
        $running = Process::query()->runningInBackground()->whereKey($stopped->segmentId)->option();

        foreach ($running as $process) {
            $launcher = $this->drivers->processLauncherFor($process->driver);
            $output = $launcher->outputOf($process->actor_id, $process->id);

            $data = FinishProcessData::from([
                'output' => $output,
                'exitCode' => $stopped->exitCode,
            ]);

            $this->commands->dispatch(new FinishProcessCommand($process->id, $data));
        }
    }
}
