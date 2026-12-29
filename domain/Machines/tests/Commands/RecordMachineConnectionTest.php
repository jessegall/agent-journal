<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Machines\Commands\RecordMachineConnection\RecordMachineConnectionCommand;
use Domain\Machines\Commands\StopMachineRight\StopMachineRightCommand;
use Domain\Machines\Data\MachineConnectionData;
use Domain\Machines\Enums\MachineRight;
use Domain\Machines\Models\Machine;
use Domain\Machines\Tests\Concerns\ReachesConnectionService;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordMachineConnectionCommand::class)]
final class RecordMachineConnectionTest extends EngineTestCase
{
    use ReachesConnectionService;

    public function test_it_is_kept_for_a_machine_that_runs_processes(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        $machineId = $this->processMachine()->id;

        $command = new RecordMachineConnectionCommand(new Some($machineId), $this->connectionData());

        $this->assertTrue($this->dispatch($command));

        $machine = Machine::query()->findOrFail($machineId);

        $this->assertTrue($machine->isConnectedToService());
    }

    public function test_a_machine_without_the_right_is_not_known(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        $machineId = $this->processMachine()->id;

        $this->dispatch(new StopMachineRightCommand($machineId, MachineRight::RunsProcesses));

        $command = new RecordMachineConnectionCommand(new Some($machineId), $this->connectionData());

        $this->assertFalse($this->dispatch($command));
    }

    private function connectionData(): MachineConnectionData
    {
        return MachineConnectionData::validateAndCreate([
            'door' => 'front', 'caller' => 'unknown', 'version' => '1.0.0', 'protocol' => 1, 'system' => 'linux-arm',
            'docker' => 'on', 'places' => 2, 'memoryBytes' => 1, 'diskBytes' => 1, 'hasYes' => true,
        ]);
    }
}
