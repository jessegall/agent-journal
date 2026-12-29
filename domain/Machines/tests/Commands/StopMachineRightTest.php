<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Commands;

use Domain\Machines\Commands\OfferMachine\OfferMachineCommand;
use Domain\Machines\Commands\StopMachineRight\StopMachineRightCommand;
use Domain\Machines\Enums\MachineRight;
use Domain\Machines\Exceptions\MachineRefused;
use Domain\Machines\Models\Machine;
use Domain\Machines\Tests\Concerns\ConnectsMachines;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StopMachineRightCommand::class)]
final class StopMachineRightTest extends EngineTestCase
{
    use ConnectsMachines;

    public function test_stopping_hosts_agents_ends_the_old_key_and_leaves_the_machine(): void
    {
        $this->actor();

        $machineId = $this->onlineMachine()->id;

        $this->dispatch(new StopMachineRightCommand($machineId, MachineRight::HostsAgents));

        $machine = Machine::query()->findOrFail($machineId);

        $this->assertTrue($machine->key_digest->isEmpty());
        $this->assertFalse(Machine::query()->connected()->exists());
        $this->assertFalse(Machine::query()->takingWork()->exists());
        $this->assertSame('Laptop 2', $machine->name->get());
    }

    public function test_another_user_cannot_stop_a_right(): void
    {
        $this->actor();

        $machineId = $this->onlineMachine()->id;

        $this->actor();

        $command = new StopMachineRightCommand($machineId, MachineRight::HostsAgents);

        $this->assertThrows(fn () => $this->dispatch($command), MachineRefused::class);
        $this->assertTrue(Machine::query()->connected()->exists());
    }
}
