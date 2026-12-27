<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Engine\Sessions\Models\DriverRun;
use App\Http\Actions\ReaderActionAddress;
use Domain\Terminals\Commands\RemoveMachine\RemoveMachineCommand;
use Domain\Terminals\Models\Machine;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RemoveMachineCommand::class)]
final class RemoveMachineTest extends EngineTestCase
{
    use OffersMachines;
    use StartsTerminalChats;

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

    public function test_removing_the_machine_revokes_its_run_token_and_leaves_the_parents_run_active(): void
    {
        $parent = $this->startedChat();
        $machine = $this->onlineMachine();
        $command = $this->startOnMachine($machine, $parent);
        $this->asActor($parent->actorId, fn () => $this->dispatch($command));
        $token = MachineAgent::query()->sole()->start['token'];
        $this->assertTrue(DriverRun::query()->withToken($token)->exists());

        $this->post(ReaderActionAddress::of(RemoveMachineCommand::class, $machine->id))->assertRedirect();

        $this->assertFalse(DriverRun::query()->withToken($token)->exists());
        $this->assertTrue(DriverRun::query()->findOrFail($parent->id)->isActive());
    }
}
