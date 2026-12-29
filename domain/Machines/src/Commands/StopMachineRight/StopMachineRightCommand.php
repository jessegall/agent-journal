<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\StopMachineRight;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Machines\Commands\MachineCommand;
use Domain\Machines\Enums\MachineRight;
use Domain\Machines\Models\Machine;

/**
 * Takes one right from a machine by ending its key.
 *
 * @extends MachineCommand<null>
 */
#[Atomic]
#[PageCommand]
#[Policy(Machine::class, Authorize::Update)]
final readonly class StopMachineRightCommand extends MachineCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Machine::class)]
        public string $machineId,
        public MachineRight $right,
    ) {}
}
