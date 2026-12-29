<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ReportMachine;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Data\MachineReadingData;
use Domain\Terminals\Data\MachineReplyData;
use SensitiveParameter;

/**
 * Records a worker's report and gives the worker the next run.
 *
 * @extends TerminalCommand<MachineReplyData>
 */
#[Atomic]
#[InternalCommand]
final readonly class ReportMachineCommand extends TerminalCommand
{
    public function __construct(
        public string $machineId,
        #[SensitiveParameter]
        public string $key,
        public MachineReadingData $reading,
    ) {}
}
