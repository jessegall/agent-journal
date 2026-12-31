<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Dto\ProcessLocation;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds the machine a process runs on. Every question about a running process goes through it, so none can be asked of
 * the container of another agent.
 */
#[Scoped]
final readonly class ProcessMachineResolver
{
    public function __construct(private DriverRegistry $drivers, private ProcessPlaceResolver $places) {}

    /**
     * The machine at the location of a process.
     */
    public function at(ProcessLocation $location): ProcessMachine
    {
        $launcher = $location->place
            ->map($this->places->launcherOf(...))
            ->getOrCall(fn (): ProcessLauncher => $this->drivers->processLauncherFor($location->driver));

        return new ProcessMachine(
            $launcher,
            $location->actorId,
            $location->runId,
            $location->processId,
            $location->machineId,
        );
    }
}
