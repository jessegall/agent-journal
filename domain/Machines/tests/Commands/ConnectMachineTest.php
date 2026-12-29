<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Commands;

use Domain\Machines\Commands\ConnectMachine\ConnectMachineCommand;
use Domain\Machines\Exceptions\MachineRefused;
use Domain\Machines\Tests\Concerns\ConnectsMachines;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ConnectMachineCommand::class)]
final class ConnectMachineTest extends EngineTestCase
{
    use ConnectsMachines;

    public function test_it_connects_once_and_only_keeps_the_key_digest(): void
    {
        $this->actor();

        $machine = $this->offerMachine();
        $code = $machine->oneTimeCode()->get();
        $command = $this->connectMachineCommand($machine, $code);

        $connected = $this->dispatch($command);

        $this->assertSame('Laptop 2', $connected->name->get());
        $this->assertTrue($connected->isOnline);
        $this->assertSame($command->data->keyDigest, $machine->fresh()->key_digest->get());
        $this->assertTrue($machine->fresh()->code_digest->isEmpty());
        $this->assertArrayNotHasKey('keyDigest', $connected->toArray());
        $this->assertThrows(fn () => $this->dispatch($command), MachineRefused::class);
    }

    public function test_a_wrong_code_leaves_the_line_open(): void
    {
        $this->actor();

        $machine = $this->offerMachine();
        $another = $this->offerMachine()->oneTimeCode()->get();
        $command = $this->connectMachineCommand($machine, $another);

        $this->assertThrows(fn () => $this->dispatch($command), MachineRefused::class);

        $this->assertTrue($machine->fresh()->oneTimeCode()->isDefined());
        $this->assertFalse($machine->fresh()->isOnline());
    }

    public function test_the_same_owner_cannot_connect_two_machines_with_the_same_name(): void
    {
        $this->actor();
        $this->connectedMachine();

        $this->assertThrows($this->connectedMachine(...), MachineRefused::class);
    }
}
