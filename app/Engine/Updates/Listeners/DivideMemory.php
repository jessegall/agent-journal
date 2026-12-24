<?php

declare(strict_types=1);

namespace App\Engine\Updates\Listeners;

use App\Engine\Machine\Events\ResourcesApplied;
use App\Engine\Machine\MachineShares;
use App\Engine\Settings\Events\SettingUpdated;
use App\Engine\Updates\DockerMemoryFolder;

/**
 * Writes how the memory of the machine is divided for the script that does it. Only what a user applied restarts Docker,
 * as every container of the machine stops with it.
 */
final readonly class DivideMemory
{
    public function __construct(private DockerMemoryFolder $folder) {}

    /**
     * Writes the part of the agents when a value it follows from changed, and requests the memory of Docker.
     */
    public function handle(SettingUpdated|ResourcesApplied $event): void
    {
        if ($event instanceof ResourcesApplied) {
            $this->folder->requestDockerMemory();

            return;
        }

        if (in_array($event->key, [MachineShares::TOTAL, MachineShares::AGENT_MEMORY], true)) {
            $this->folder->writeAgentMemory();
        }
    }
}
