<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RemoveMachine;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\Machine;

/**
 * Removes a machine from the journal and revokes its key.
 *
 * @extends TerminalCommand<null>
 */
#[Atomic]
#[PageCommand]
#[Policy(Machine::class, Authorize::Delete)]
final readonly class RemoveMachineCommand extends TerminalCommand
{
    public function __construct(
        #[Target(Machine::class)]
        public string $machineId,
    ) {}
}
