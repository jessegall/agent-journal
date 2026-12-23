<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Models\Process;

/**
 * Reads whether a process that has its place in the line also has its start, as a start may get lost on its way.
 */
final readonly class ProcessStartReader
{
    public function __construct(private DriverRegistry $drivers) {}

    /**
     * Whether the process started, or its machine has its start; never for one that waits in the line.
     */
    public function isHandedOver(Process $process): bool
    {
        if ($process->started_at->isDefined()) {
            return true;
        }

        if ($process->status->isNot(ProcessStatus::Running)) {
            return false;
        }

        return $this->drivers->processLauncherFor($process->processDriver())
            ->isHandedOver($process->machineActorId(), $process->id);
    }
}
