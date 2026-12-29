<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\OfferMachine;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Machines\Commands\MachineCommand;
use Domain\Machines\Models\Machine;

/**
 * Offers one line for a machine to connect to the actor's journal.
 *
 * @extends MachineCommand<void>
 */
#[InternalCommand]
#[Policy(Machine::class, Authorize::Create)]
final readonly class OfferMachineCommand extends MachineCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;
}
