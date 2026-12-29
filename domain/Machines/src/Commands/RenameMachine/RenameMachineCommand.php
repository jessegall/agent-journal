<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\RenameMachine;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Machines\Commands\MachineCommand;
use Domain\Machines\Data\RenameMachineData;
use Domain\Machines\Models\Machine;
use Domain\Machines\Resources\MachineResource;

/**
 * Renames one of the user's machines.
 *
 * @extends MachineCommand<MachineResource>
 */
#[PageCommand]
#[Policy(Machine::class, Authorize::Update)]
final readonly class RenameMachineCommand extends MachineCommand
{
    public function __construct(
        #[Target(Machine::class)]
        public string $machineId,
        public RenameMachineData $data,
    ) {}
}
