<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Http\Data\PageActionData;
use Domain\Terminals\Commands\ReportMachine\ReportMachineCommand;
use Domain\Terminals\Commands\StopMachineAgent\StopMachineAgentCommand;
use Domain\Terminals\Data\MachineReadingData;
use Domain\Terminals\Enums\MachineAgentState;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StopMachineAgentCommand::class)]
final class StopMachineAgentTest extends EngineTestCase
{
    use OffersMachines;
    use StartsTerminalChats;

    public function test_a_stop_requested_while_the_machine_is_asleep_wins_when_it_returns(): void
    {
        $parent = $this->startedChat();
        $machine = $this->onlineMachine();
        $start = $this->startOnMachine($machine, $parent);
        $this->asActor($parent->actorId, fn () => $this->dispatch($start));
        $work = MachineAgent::query()->sole();
        $key = $this->machineKey($machine->id);
        $runs = $this->app->make(DriverRunStore::class);
        $this->travel(8)->hours();

        $this->dispatch(new StopMachineAgentCommand($work->id));

        $this->assertSame(MachineAgentState::Stopping, $work->refresh()->state);
        $this->assertTrue($runs->findById($work->run_id)->get()->isActive());

        $report = $this->machineReading(str_repeat('a', 32));
        $reading = MachineReadingData::validateAndCreate($report);
        $returned = $this->dispatch(new ReportMachineCommand($machine->id, $key, $reading));

        $this->assertContains($work->run_id, $returned->stops);
        $this->assertTrue($returned->start->isEmpty());

        $report['stopped'] = [$work->run_id];
        $ack = MachineReadingData::validateAndCreate($report);
        $reply = $this->dispatch(new ReportMachineCommand($machine->id, $key, $ack));

        $this->assertContains($work->run_id, $reply->stopped);
        $this->assertSame(MachineAgentState::Stopped, $work->refresh()->state);
        $this->assertFalse($runs->findById($work->run_id)->get()->isActive());
    }

    public function test_another_journal_user_cannot_stop_this_machine_run_from_the_web(): void
    {
        $parent = $this->startedChat();
        $machine = $this->onlineMachine();
        $start = $this->startOnMachine($machine, $parent);
        $this->asActor($parent->actorId, fn () => $this->dispatch($start));
        $work = MachineAgent::query()->sole();
        $this->actor();
        $this->withExceptionHandling();
        $action = PageActionData::ofCommand('Stop', StopMachineAgentCommand::class, $work->id);

        $this->post($action->href->get())->assertNotFound();

        $this->assertSame(MachineAgentState::Preparing, $work->refresh()->state);
    }
}
