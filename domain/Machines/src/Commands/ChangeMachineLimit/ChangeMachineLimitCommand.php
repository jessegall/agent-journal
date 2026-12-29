<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\ChangeMachineLimit;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Machines\Commands\MachineCommand;
use Domain\Machines\Data\ChangeMachineLimitData;
use Domain\Machines\Models\Machine;
use Domain\Machines\Resources\MachineResource;

/**
 * Changes the limit for one of the user's machines.
 *
 * @extends MachineCommand<MachineResource>
 */
#[PageCommand]
#[Policy(Machine::class, Authorize::Update)]
final readonly class ChangeMachineLimitCommand extends MachineCommand
{
    public function __construct(
        #[Target(Machine::class)]
        public string $machineId,
        public ChangeMachineLimitData $data,
    ) {}
}
