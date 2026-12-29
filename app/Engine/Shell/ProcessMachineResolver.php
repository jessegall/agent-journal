<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Shell\Dto\ProcessLocation;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds the machine a process runs on. Every question about a running process goes through it, so none can be asked of
 * the container of another agent.
 */
#[Scoped]
final readonly class ProcessMachineResolver
{
    public function __construct(private DriverRegistry $drivers) {}

    /**
     * The machine at the location of a process.
     */
    public function at(ProcessLocation $location): ProcessMachine
    {
        return new ProcessMachine(
            $this->drivers->processLauncherFor($location->driver),
            $location->actorId,
            $location->runId,
            $location->processId,
        );
    }
}
