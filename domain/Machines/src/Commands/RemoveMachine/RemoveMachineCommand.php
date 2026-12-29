<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\RemoveMachine;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Machines\Commands\MachineCommand;
use Domain\Machines\Models\Machine;

/**
 * Removes a machine from the journal and revokes its key.
 *
 * @extends MachineCommand<null>
 */
#[Atomic]
#[PageCommand(outcome: PageOutcome::List)]
#[Policy(Machine::class, Authorize::Delete)]
final readonly class RemoveMachineCommand extends MachineCommand
{
    public function __construct(
        #[Target(Machine::class)]
        public string $machineId,
    ) {}
}
