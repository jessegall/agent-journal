<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Migrations;

use Domain\Machines\Commands\RecordMachineReport\RecordMachineReportCommand;
use Domain\Machines\Data\MachineStateData;
use Domain\Machines\Models\Machine;
use Domain\Machines\Tests\Concerns\ConnectsMachines;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(
    'domain/Machines/database/migrations/2027_03_02_120000_keep_the_lines_of_machines_that_run_processes.php',
)]
final class KeepTheLinesOfMachinesMigrationTest extends EngineTestCase
{
    use ConnectsMachines;

    public function test_a_connected_machine_of_before_the_update_goes_on_and_has_no_new_right(): void
    {
        $folder = 'domain/Machines/database/migrations';
        $migration = require base_path("{$folder}/2027_03_02_120000_keep_the_lines_of_machines_that_run_processes.php");

        $this->actor();

        $machineId = $this->connectedMachine()->id;

        $migration->down();
        $migration->up();

        $state = MachineStateData::validateAndCreate($this->machineReading(str_repeat('a', 32)));

        $this->dispatch(new RecordMachineReportCommand($machineId, $this->machineKey($machineId), $state));

        $this->assertTrue(Machine::query()->takingWork()->exists());
        $this->assertFalse(Machine::query()->runningProcesses()->exists());
        $this->assertSame(0, Machine::query()->findOrFail($machineId)->events_from);
    }
}
