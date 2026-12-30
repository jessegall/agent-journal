<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Shell\Commands\RecordProcessWait\RecordProcessWaitCommand;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Progress\ProcessProgressReader;

/**
 * Keeps what the output of a running process says about waiting, when that differs from what is kept.
 */
final readonly class ProcessWaitRecorder
{
    public function __construct(private CommandBus $commands, private ProcessProgressReader $progress) {}

    /**
     * Keeps what this output says for the process with the id; output that says nothing about waiting reads nothing.
     */
    public function recordFrom(string $processId, string $output): void
    {
        foreach ($this->progress->waitIn($output) as $isWaiting) {
            foreach (Process::query()->withoutOutput()->whereKey($processId)->option() as $process) {
                $this->record($process, $isWaiting);
            }
        }
    }

    /**
     * Keeps whether the process waits, and says whether that changed something.
     */
    public function record(Process $process, bool $isWaiting): bool
    {
        if (! $process->isRunning() || $process->isWaiting() === $isWaiting) {
            return false;
        }

        $this->commands->dispatch(new RecordProcessWaitCommand($process->id, $isWaiting));

        return true;
    }
}
