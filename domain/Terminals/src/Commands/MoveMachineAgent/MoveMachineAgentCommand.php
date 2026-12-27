<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\MoveMachineAgent;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Data\MoveMachineAgentData;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Resources\MachineAgentResource;

/**
 * Requests a move of the same agent to another machine of its owner.
 *
 * @extends TerminalCommand<MachineAgentResource>
 */
#[Atomic]
#[PageCommand]
#[Policy(MachineAgent::class, Authorize::Use)]
final readonly class MoveMachineAgentCommand extends TerminalCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(MachineAgent::class)]
        public string $machineAgentId,
        public MoveMachineAgentData $data,
    ) {}
}
