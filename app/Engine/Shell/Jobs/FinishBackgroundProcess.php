<?php

declare(strict_types=1);

namespace App\Engine\Shell\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessMachineResolver;
use App\Engine\Shell\ProcessSupervisor;

/**
 * Finishes a background process once it reported its end.
 */
final readonly class FinishBackgroundProcess implements Job
{
    public function __construct(public string $segmentId, public int $exitCode) {}

    /**
     * Finishes the process with the end of its output and its exit code. For a segment of a shell line it does nothing,
     * unless the line was asked to end and this was the last of it.
     */
    public function handle(
        ProcessMachineResolver $machines,
        CommandBus $commands,
        ProcessSupervisor $supervisor,
    ): void {
        $running = Process::query()->runningInBackground()->whereKey($this->segmentId)->option();

        foreach ($running as $process) {
            $machine = $machines->at($process->location());
            $data = FinishProcessData::new($this->exitCode, $machine->output(), $machine->usedMemory());

            $commands->dispatch(new FinishProcessCommand($process->id, $data));
        }

        $supervisor->superviseStopOf($this->segmentId);
    }
}
