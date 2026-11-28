<?php

declare(strict_types=1);

namespace App\Agents\Commands\OpenBindingMainRuntime;

use App\Accounts\Enums\CommandEntry;
use App\Agents\Commands\OpenAgentRuntime\OpenAgentRuntimeCommand;
use App\Agents\Drivers\Enums\DriverType;
use App\Attributes\Commands\Entry;
use App\Sessions\OpenedRuntime;
use App\Support\Command;

/**
 * Opens the main runtime of a connected project's main agent in its folder, on the host of its binding. The agent
 * belongs to that project's own environment, so it takes no seat at this journal's main desk. Run for an authenticated
 * host by the journal itself (internal, not exported).
 *
 * @extends Command<OpenedRuntime>
 */
#[Entry(CommandEntry::HostControl)]
final readonly class OpenBindingMainRuntimeCommand extends Command
{
    public function __construct(
        public string $bindingId,
        public string $agentId,
        public string $hostId,
        public string $folder,
        public string $driver,
        public string $driverBuild,
        public string $profile,
        public string|null $model,
        public string|null $effort = null,
    ) {}

    /**
     * The same opening as an OpenAgentRuntimeCommand on the host, in the driver type the main agent resolved.
     */
    public function asAgentRuntime(DriverType $driverType): OpenAgentRuntimeCommand
    {
        return new OpenAgentRuntimeCommand(
            $this->agentId,
            $this->hostId,
            $this->folder,
            $this->driver,
            $this->driverBuild,
            $this->profile,
            $driverType,
            $this->model,
            $this->effort,
        );
    }
}
