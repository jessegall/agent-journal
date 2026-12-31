<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\ApproveMachineRoom;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Machines\Commands\MachineCommand;
use Domain\Machines\Data\ApproveRoomData;
use Domain\Machines\Models\Machine;
use Domain\Machines\Resources\MachineResource;

/**
 * Says yes to the larger room a machine reports.
 *
 * @extends MachineCommand<MachineResource>
 */
#[PageCommand]
#[Policy(Machine::class, Authorize::Update)]
final readonly class ApproveMachineRoomCommand extends MachineCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Machine::class)]
        public string $machineId,
        public ApproveRoomData $data,
    ) {}
}
