<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Machines\Commands\RecordMachineConnection\RecordMachineConnectionCommand;
use Domain\Machines\Commands\RecordMachineRoom\RecordMachineRoomCommand;
use Domain\Machines\Commands\StopMachineRight\StopMachineRightCommand;
use Domain\Machines\Data\MachineConnectionData;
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

    public function test_only_an_event_with_a_good_time_clears_a_clock_that_was_off(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        $machineId = $this->processMachine()->id;

        $now = now()->getTimestamp();
        $hello = MachineConnectionData::validateAndCreate([
            'door' => 'front', 'caller' => 'unknown', 'version' => '1.1.0', 'protocol' => 2, 'system' => 'linux-arm',
            'docker' => 'on', 'places' => 2, 'memoryBytes' => 1, 'diskBytes' => 1, 'hasYes' => true,
            'clock' => $now - 600,
        ]);

        $this->dispatch(new RecordMachineConnectionCommand(new Some($machineId), $hello));

        $waited = new MachineRoomReportData(7, 2, 'on', at: new Some($now - 600), heardAt: new Some($now));

        $this->report($machineId, $waited);

        $this->assertTrue(Machine::query()->findOrFail($machineId)->is_clock_off);

        $fresh = new MachineRoomReportData(8, 2, 'on', at: new Some($now - 1), heardAt: new Some($now));

        $this->report($machineId, $fresh);

        $this->assertFalse(Machine::query()->findOrFail($machineId)->is_clock_off);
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

    private function report(string $machineId, MachineRoomReportData $data): void
    {
        $this->dispatch(new RecordMachineRoomCommand(new Some($machineId), $data));
    }
}
