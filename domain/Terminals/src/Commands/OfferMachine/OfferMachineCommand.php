<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\OfferMachine;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Dto\MachineLine;
use Domain\Terminals\Models\Machine;

/**
 * Offers one line for a machine to connect to the actor's journal.
 *
 * @extends TerminalCommand<MachineLine>
 */
#[InternalCommand]
#[Policy(Machine::class, Authorize::Create)]
final readonly class OfferMachineCommand extends TerminalCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;
}
