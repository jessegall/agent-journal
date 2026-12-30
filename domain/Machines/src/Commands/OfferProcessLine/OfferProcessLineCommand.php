<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\OfferProcessLine;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Machines\Commands\MachineCommand;
use Domain\Machines\Models\Machine;

/**
 * Offers one line for Runs processes, for a new machine or one the actor has, and gives the line to paste; none while it
 * waits for the program.
 *
 * @extends MachineCommand<Option<string>>
 */
#[PageCommand]
#[Policy(Machine::class, Authorize::Create)]
final readonly class OfferProcessLineCommand extends MachineCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  Option<string>  $machineId  the machine that gets the right; none for a new one
     */
    public function __construct(
        #[Target(Machine::class, mustBeFound: true)]
        public Option $machineId = new None(),
    ) {}
}
