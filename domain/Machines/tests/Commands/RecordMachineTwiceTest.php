<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Machines\Commands\RecordMachineTwice\RecordMachineTwiceCommand;
use Domain\Machines\Commands\StopMachineRight\StopMachineRightCommand;
use Domain\Machines\Data\MachineTwiceData;
use Domain\Machines\Enums\MachineRight;
use Domain\Machines\Models\Machine;
use Domain\Machines\Tests\Concerns\ReachesConnectionService;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordMachineTwiceCommand::class)]
final class RecordMachineTwiceTest extends EngineTestCase
{
    use ReachesConnectionService;

    public function test_it_is_kept_for_a_machine_that_runs_processes(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        $machineId = $this->processMachine()->id;

        $command = new RecordMachineTwiceCommand(new Some($machineId), new MachineTwiceData('front', 'unknown'));

        $this->assertTrue($this->dispatch($command));

        $machine = Machine::query()->findOrFail($machineId);

        $this->assertTrue($machine->twice_at->isDefined());
    }

    public function test_a_machine_without_the_right_is_not_known(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        $machineId = $this->processMachine()->id;

        $this->dispatch(new StopMachineRightCommand($machineId, MachineRight::RunsProcesses));

        $command = new RecordMachineTwiceCommand(new Some($machineId), new MachineTwiceData('front', 'unknown'));

        $this->assertFalse($this->dispatch($command));
    }
}
