<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Machines\Commands\RecordMachineRoom\RecordMachineRoomCommand;
use Domain\Machines\Commands\StopMachineRight\StopMachineRightCommand;
use Domain\Machines\Data\MachineRoomReportData;
use Domain\Machines\Enums\MachineRight;
use Domain\Machines\Models\Machine;
use Domain\Machines\Tests\Concerns\ReachesConnectionService;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordMachineRoomCommand::class)]
final class RecordMachineRoomTest extends EngineTestCase
{
    use ReachesConnectionService;

    public function test_it_is_kept_for_a_machine_that_runs_processes(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        $machineId = $this->processMachine()->id;

        $command = new RecordMachineRoomCommand(new Some($machineId), new MachineRoomReportData(7, 1, 'off'));

        $this->assertTrue($this->dispatch($command));

        $machine = Machine::query()->findOrFail($machineId);

        $this->assertSame(8, $machine->events_from);
    }

    public function test_a_machine_without_the_right_is_not_known(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        $machineId = $this->processMachine()->id;

        $this->dispatch(new StopMachineRightCommand($machineId, MachineRight::RunsProcesses));

        $command = new RecordMachineRoomCommand(new Some($machineId), new MachineRoomReportData(7, 1, 'off'));

        $this->assertFalse($this->dispatch($command));
    }
}
