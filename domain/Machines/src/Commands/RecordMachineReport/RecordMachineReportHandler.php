<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\RecordMachineReport;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Machines\Dto\MachineReport;
use Domain\Machines\Models\Machine;
use Domain\Machines\Support\MachineAddress;

/**
 * Keeps what the machine says and gives it back with the address of the Machines page.
 */
#[Handles(RecordMachineReportCommand::class)]
final readonly class RecordMachineReportHandler extends CommandHandler
{
    public function __construct(private MachineAddress $address) {}

    /**
     * Records the report; refused when the key is not the machine's.
     */
    public function handle(RecordMachineReportCommand $command, Machine $machine): MachineReport
    {
        $machine->report($command->state, $command->key);

        $resource = $machine->asResource();
        $settings = $this->address->settings();

        return new MachineReport($resource, $settings);
    }
}
