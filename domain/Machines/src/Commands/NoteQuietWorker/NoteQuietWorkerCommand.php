<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\NoteQuietWorker;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Machines\Commands\MachineCommand;
use Domain\Machines\Models\Machine;

/**
 * Says that the old worker of a machine stopped reporting.
 *
 * @extends MachineCommand<void>
 */
#[InternalCommand]
final readonly class NoteQuietWorkerCommand extends MachineCommand
{
    public function __construct(
        #[Target(Machine::class)]
        public string $machineId,
    ) {}
}
