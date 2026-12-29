<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\OfferMachine;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Machines\Commands\MachineCommand;
use Domain\Machines\Models\Machine;

/**
 * Offers one line for a machine to host agents, a new one or one the actor has.
 *
 * @extends MachineCommand<void>
 */
#[InternalCommand]
#[Policy(Machine::class, Authorize::Create)]
final readonly class OfferMachineCommand extends MachineCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  Option<string>  $machineId  the machine the line is for; none for a new one
     */
    public function __construct(
        #[Target(Machine::class, mustBeFound: true)]
        public Option $machineId = new None(),
    ) {}
}
