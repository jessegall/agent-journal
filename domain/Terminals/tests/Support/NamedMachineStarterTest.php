<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use Domain\Core\Agents\Dto\MachineAgentStart;
use Domain\Terminals\Commands\ChangeMachineLimit\ChangeMachineLimitCommand;
use Domain\Terminals\Data\ChangeMachineLimitData;
use Domain\Terminals\Exceptions\MachineRefused;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Runners\NamedMachineStarter;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NamedMachineStarter::class)]
final class NamedMachineStarterTest extends EngineTestCase
{
    use OffersMachines;
    use StartsTerminalChats;

    public function test_any_prefers_the_roomier_machine_and_then_uses_the_one_still_free(): void
    {
        $parent = $this->startedChat();
        $small = $this->onlineMachine('Laptop 1');
        $large = $this->onlineMachine('Laptop 2');
        $limit = ChangeMachineLimitData::validateAndCreate(['agentsAtOnce' => 1]);
        $this->dispatch(new ChangeMachineLimitCommand($small->id, $limit));
        $options = $this->startOnMachine($small, $parent)->start->options;
        $start = new MachineAgentStart('any', $parent->origin(), $options);
        $starter = $this->domain(NamedMachineStarter::class);
        $begin = fn () => $starter->startOnMachine($this->current()->actor(), $start);

        $first = $this->asActor($parent->actorId, $begin);

        $this->assertStringContainsString('Laptop 2', $first->placement->get());
        $this->assertSame($large->id, MachineAgent::query()->sole()->machine_id);

        $second = $this->asActor($parent->actorId, $begin);
        $last = $this->asActor($parent->actorId, $begin);

        $this->assertStringContainsString('Laptop 1', $second->placement->get());
        $this->assertStringContainsString('Laptop 2', $last->placement->get());
        $this->assertSame(1, MachineAgent::query()->onMachine($small->id)->count());

        $this->expectException(MachineRefused::class);
        $this->asActor($parent->actorId, $begin);
    }

    public function test_any_refuses_when_the_only_eligible_machine_is_offline(): void
    {
        $parent = $this->startedChat();
        $machine = $this->onlineMachine();
        $options = $this->startOnMachine($machine, $parent)->start->options;
        $start = new MachineAgentStart('any', $parent->origin(), $options);
        $this->travel(2)->minutes();
        $starter = $this->domain(NamedMachineStarter::class);

        $this->expectException(MachineRefused::class);
        $this->asActor($parent->actorId, fn () => $starter->startOnMachine($this->current()->actor(), $start));
    }
}
