<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Commands;

use App\Http\Actions\ReaderActionAddress;
use Domain\Machines\Commands\RemoveMachine\RemoveMachineCommand;
use Domain\Machines\Models\Machine;
use Domain\Machines\Tests\Concerns\ConnectsMachines;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RemoveMachineCommand::class)]
final class RemoveMachineTest extends EngineTestCase
{
    use ConnectsMachines;

    public function test_a_user_removes_their_own_machine(): void
    {
        $this->actor();

        $machine = $this->connectedMachine();

        $this->post(ReaderActionAddress::of(RemoveMachineCommand::class, $machine->id))->assertRedirect();

        $this->assertTrue(Machine::findById($machine->id)->isEmpty());
    }

    public function test_another_user_cannot_remove_the_machine_but_a_journal_owner_can(): void
    {
        $this->actor();

        $machine = $this->connectedMachine();
        $address = ReaderActionAddress::of(RemoveMachineCommand::class, $machine->id);

        $this->withExceptionHandling();
        $this->actor();

        $this->post($address)->assertNotFound();
        $this->assertTrue(Machine::findById($machine->id)->isDefined());

        $this->actingOwner();
        $this->post($address)->assertRedirect();
        $this->assertTrue(Machine::findById($machine->id)->isEmpty());
    }
}
