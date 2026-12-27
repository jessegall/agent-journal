<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\StopMachineAgent;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Resources\MachineAgentResource;

/**
 * Asks the machine to stop one of the owner's agents.
 *
 * @extends TerminalCommand<MachineAgentResource>
 */
#[PageCommand]
#[Policy(MachineAgent::class, Authorize::Update)]
final readonly class StopMachineAgentCommand extends TerminalCommand
{
    public function __construct(
        #[Target(MachineAgent::class)]
        public string $machineAgentId,
    ) {}
}
