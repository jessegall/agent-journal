<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Http\Live\LiveGroup;
use Domain\Terminals\Commands\OfferMachine\OfferMachineCommand;
use Domain\Terminals\Events\MachineChanged;
use Domain\Terminals\Events\MachineEvent;
use Domain\Terminals\Models\Machine;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OfferMachineCommand::class)]
final class OfferMachineTest extends EngineTestCase
{
    use OffersMachines;

    public function test_a_line_belongs_to_the_user_and_stores_its_digest(): void
    {
        $owner = $this->actor();
        $this->recordEvents();

        $machine = $this->offerMachine();
        $code = $machine->oneTimeCode()->get();

        $this->assertSame($owner->actorId(), $machine->actor_id);
        $this->assertSame(Machine::digestOf($code), $machine->code_digest->get());
        $this->assertTrue($machine->key_digest->isEmpty());
        $this->assertRaised(MachineChanged::class);

        $sentNames = LiveGroup::broadcastNamesOf(new MachineChanged($machine->id, $owner->actorId()));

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
}
