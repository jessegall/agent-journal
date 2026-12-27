<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ChangeMachineLimit;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Data\ChangeMachineLimitData;
use Domain\Terminals\Models\Machine;
use Domain\Terminals\Resources\MachineResource;

/**
 * Changes the limit for one of the user's machines.
 *
 * @extends TerminalCommand<MachineResource>
 */
#[PageCommand]
#[Policy(Machine::class, Authorize::Update)]
final readonly class ChangeMachineLimitCommand extends TerminalCommand
{
    public function __construct(
        #[Target(Machine::class)]
        public string $machineId,
        public ChangeMachineLimitData $data,
    ) {}
}
