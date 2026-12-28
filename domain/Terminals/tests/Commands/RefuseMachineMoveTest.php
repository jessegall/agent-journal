<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use Domain\Notifications\Models\Notification;
use Domain\Terminals\Commands\MoveMachineAgent\MoveMachineAgentCommand;
use Domain\Terminals\Commands\RefuseMachineMove\RefuseMachineMoveCommand;
use Domain\Terminals\Commands\ReportMachine\ReportMachineCommand;
use Domain\Terminals\Data\MachineReadingData;
use Domain\Terminals\Data\MoveMachineAgentData;
use Domain\Terminals\Enums\MachineAgentState;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RefuseMachineMoveCommand::class)]
final class RefuseMachineMoveTest extends EngineTestCase
{
    use OffersMachines;
    use StartsTerminalChats;

    public function test_a_refused_move_waits_thirty_minutes_and_then_gives_the_run_back(): void
    {
        $this->freezeTime();
        $source = $this->movingAgent();
        $refuse = new RefuseMachineMoveCommand($source->id);
        $before = $source->refresh()->move->get()->previousState;

        $this->dispatch($refuse);
        $this->travel(29)->minutes();
        $this->dispatch($refuse);

        $this->assertSame(MachineAgentState::Moving, $source->refresh()->state);
        $this->assertTrue($source->move->isDefined());
        $this->assertSame(0, Notification::query()->count());

        $this->travel(2)->minutes();
        $this->dispatch($refuse);

        $this->assertSame($before, $source->refresh()->state);
        $this->assertTrue($source->move->isEmpty());
        $notification = Notification::query()->sole();
        $this->assertSame('Move stopped', $notification->title);
    }

    public function test_a_move_given_up_after_its_source_ended_leaves_the_run_stopped(): void
    {
        $this->freezeTime();
        $source = $this->movingAgent();
        $report = [...$this->machineReading(str_repeat('a', 32)), 'stopped' => [$source->run_id]];
        $reading = MachineReadingData::validateAndCreate($report);
        $key = $this->machineKey($source->machine_id);
        $this->dispatch(new ReportMachineCommand($source->machine_id, $key, $reading));

        $this->dispatch(new RefuseMachineMoveCommand($source->id));
        $this->travel(31)->minutes();
        $this->dispatch(new RefuseMachineMoveCommand($source->id));

        $this->assertSame(MachineAgentState::Stopped, $source->refresh()->state);
        $this->assertTrue($source->move->isEmpty());
    }

    /**
     * A run on one machine, waiting to move to another before its driver was confirmed.
     */
    private function movingAgent(): MachineAgent
    {
        $parent = $this->startedChat();
        $machine = $this->onlineMachine('Laptop 1');
        $this->onlineMachine('Laptop 2');
        $start = $this->startOnMachine($machine, $parent);
        $this->asActor($parent->actorId, fn () => $this->dispatch($start));
        $source = MachineAgent::query()->sole();
        $this->dispatch(new MoveMachineAgentCommand($source->id, new MoveMachineAgentData('Laptop 2')));

        return $source;
    }
}
