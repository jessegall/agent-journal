<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use Domain\Terminals\Commands\MoveMachineAgent\MoveMachineAgentCommand;
use Domain\Terminals\Data\MoveMachineAgentData;
use Domain\Terminals\Enums\MachineAgentState;
use Domain\Terminals\Events\TerminalNewsReported;
use Domain\Terminals\Exceptions\MachineStartRefused;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MoveMachineAgentCommand::class)]
final class MoveMachineAgentTest extends EngineTestCase
{
    use OffersMachines;
    use StartsTerminalChats;

    public function test_a_move_waits_for_the_source_and_tells_the_agent(): void
    {
        $source = $this->runningOnMachine();
        $destination = $this->onlineMachine('Laptop 2');

        $this->recordEvents();

        $this->dispatch(new MoveMachineAgentCommand($source->id, new MoveMachineAgentData('Laptop 2')));

        $source->refresh();

        $this->assertSame(MachineAgentState::Moving, $source->state);
        $this->assertSame($destination->id, $source->move->get()->destinationId);

        $this->assertRaised(
            TerminalNewsReported::class,
            static fn (TerminalNewsReported $event): bool => $event->source === "machine-move:{$source->id}",
        );
    }

    public function test_a_machine_the_owner_does_not_have_is_refused(): void
    {
        $source = $this->runningOnMachine();

        $this->expectException(MachineStartRefused::class);

        $this->dispatch(new MoveMachineAgentCommand($source->id, new MoveMachineAgentData('Nowhere')));
    }

    /**
     * A run that works on the machine Laptop 1.
     */
    private function runningOnMachine(): MachineAgent
    {
        $parent = $this->startedChat();
        $start = $this->startOnMachine($this->onlineMachine('Laptop 1'), $parent);

        $this->asActor($parent->actorId, fn () => $this->dispatch($start));

        return MachineAgent::query()->sole();
    }
}
