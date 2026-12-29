<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Commands;

use App\Engine\Options\Some;
use App\Http\Live\LiveGroup;
use Domain\Machines\Commands\OfferMachine\OfferMachineCommand;
use Domain\Machines\Events\MachineLineChanged;
use Domain\Machines\Events\MachineEvent;
use Domain\Machines\Exceptions\MachineRefused;
use Domain\Machines\Models\Machine;
use Domain\Machines\Tests\Concerns\ConnectsMachines;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OfferMachineCommand::class)]
final class OfferMachineTest extends EngineTestCase
{
    use ConnectsMachines;

    public function test_a_line_belongs_to_the_user_and_stores_its_digest(): void
    {
        $owner = $this->actor();

        $this->recordEvents();

        $machine = $this->offerMachine();
        $code = $machine->oneTimeCode()->get();

        $this->assertSame($owner->actorId(), $machine->actor_id);
        $this->assertSame(Machine::digestOf($code), $machine->code_digest->get());
        $this->assertTrue($machine->key_digest->isEmpty());
        $this->assertRaised(MachineLineChanged::class);

        $sentNames = LiveGroup::broadcastNamesOf(new MachineLineChanged($machine->id, $owner->actorId()));

        $this->assertContains(LiveGroup::listenedNameOf(MachineEvent::class), $sentNames);
    }

    public function test_a_line_is_no_longer_valid_after_five_minutes(): void
    {
        $this->actor();

        $machine = $this->offerMachine();
        $code = $machine->oneTimeCode()->get();

        $this->travel(5)->minutes();

        $this->assertTrue($machine->oneTimeCode()->isEmpty());
        $this->assertFalse(Machine::query()->withOpenCode($code)->exists());
    }

    public function test_a_line_on_a_machine_the_user_has_takes_its_own_name_again(): void
    {
        $this->actor();

        $machineId = $this->connectedMachine()->id;

        $this->dispatch(new OfferMachineCommand(new Some($machineId)));

        $machine = Machine::query()->findOrFail($machineId);
        $code = $machine->oneTimeCode()->get();

        $this->dispatch($this->connectMachineCommand($machine, $code, 'Laptop 2'));

        $this->assertSame(1, Machine::query()->count());
    }

    public function test_a_line_on_the_machine_of_another_user_is_refused(): void
    {
        $this->actor();

        $machineId = $this->connectedMachine()->id;

        $this->actor();

        $command = new OfferMachineCommand(new Some($machineId));

        $this->assertThrows(fn () => $this->dispatch($command), MachineRefused::class);
        $this->assertFalse(Machine::query()->waitingOnLine()->exists());
    }
}
