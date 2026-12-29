<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Commands;

use Domain\Machines\Commands\RecordMachineReport\RecordMachineReportCommand;
use Domain\Machines\Data\MachineStateData;
use Domain\Machines\Enums\MachineStatus;
use Domain\Machines\Exceptions\MachineRefused;
use Domain\Machines\Models\Machine;
use Domain\Machines\Tests\Concerns\ConnectsMachines;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordMachineReportCommand::class)]
final class RecordMachineReportTest extends EngineTestCase
{
    use ConnectsMachines;

    public function test_a_report_with_the_key_of_the_machine_puts_it_online(): void
    {
        $this->actor();

        $machine = $this->connectedMachine();

        $this->travel(5)->minutes();

        $state = MachineStateData::validateAndCreate($this->machineReading(str_repeat('a', 32)));

        $report = $this->dispatch(new RecordMachineReportCommand($machine->id, $this->machineKey($machine->id), $state));

        $this->assertTrue($report->machine->status->is(MachineStatus::Online));
        $this->assertSame(['codex'], $report->machine->drivers);
    }

    public function test_a_report_with_another_key_changes_nothing(): void
    {
        $this->actor();

        $machine = $this->connectedMachine();
        $state = MachineStateData::validateAndCreate($this->machineReading(str_repeat('a', 32)));
        $command = new RecordMachineReportCommand($machine->id, str_repeat('f', 64), $state);

        $this->assertThrows(fn () => $this->dispatch($command), MachineRefused::class);
        $this->assertSame([], Machine::findById($machine->id)->get()->drivers ?? []);
    }
}
