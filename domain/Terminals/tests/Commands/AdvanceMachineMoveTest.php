<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Projects\Jobs\PackProjectBundle;
use Domain\Terminals\Commands\AdvanceMachineMove\AdvanceMachineMoveCommand;
use Domain\Terminals\Commands\MoveMachineAgent\MoveMachineAgentCommand;
use Domain\Terminals\Commands\ReportMachine\ReportMachineCommand;
use Domain\Terminals\Commands\StopMachineAgent\StopMachineAgentCommand;
use Domain\Terminals\Data\MachineReadingData;
use Domain\Terminals\Data\MoveMachineAgentData;
use Domain\Terminals\Enums\MachineAgentState;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Machines\Resources\MachineResource;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Domain\Terminals\Tests\Concerns\StoresSnapshots;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AdvanceMachineMoveCommand::class)]
final class AdvanceMachineMoveTest extends EngineTestCase
{
    use OffersMachines;
    use StartsTerminalChats;
    use StoresSnapshots;

    public function test_a_verified_snapshot_moves_the_same_chat_only_after_the_source_stops(): void
    {
        Queue::fake([PackProjectBundle::class]);

        $parent = $this->startedChat();
        $old = $this->onlineMachine('Laptop 1');
        $destination = $this->onlineMachine('Laptop 2');
        $start = $this->startOnMachine($old, $parent);
        $this->asActor($parent->actorId, fn () => $this->dispatch($start));

        $source = MachineAgent::query()->sole();
        $chat = TerminalChat::query()->whereKey($source->terminal_chat_id)->firstOrFail();
        $runs = $this->app->make(DriverRunStore::class);
        $data = new MoveMachineAgentData('Laptop 2');
        $move = new MoveMachineAgentCommand($source->id, $data);
        $advance = new AdvanceMachineMoveCommand($source->id, $destination->id, $chat->id);

        $this->dispatch($move);
        $this->dispatch($advance);

        $this->assertSame(MachineAgentState::Moving, $source->refresh()->state);
        $this->assertSame(1, MachineAgent::query()->count());

        $this->storeSnapshot($source);
        $this->dispatch($advance);

        $this->assertSame(MachineAgentState::Stopping, $source->refresh()->state);
        $this->assertTrue($runs->findById($source->run_id)->get()->isActive());
        $this->assertSame(1, MachineAgent::query()->count());

        $report = $this->machineReading(str_repeat('a', 32));
        $reading = MachineReadingData::validateAndCreate([...$report, 'stopped' => [$source->run_id]]);
        $key = $this->machineKey($old->id);
        $this->dispatch(new ReportMachineCommand($old->id, $key, $reading));
        $this->dispatch($advance);
        $this->dispatch($advance);

        $next = MachineAgent::query()->onMachine($destination->id)->sole();
        $updated = TerminalChat::query()->whereKey($chat->id)->firstOrFail();

        $this->assertSame($chat->inbox_id, $updated->inbox_id);
        $this->assertSame($chat->agent_actor_id, $updated->agent_actor_id);
        $this->assertSame($chat->copy_branch->get(), $updated->copy_branch->get());
        $this->assertSame($next->run_id, $updated->driver_run_id);
        $this->assertSame($chat->version + 1, $updated->version);
        $this->assertFalse($runs->findById($source->run_id)->get()->isActive());
        $this->assertTrue($runs->findById($next->run_id)->get()->isActive());
        $this->assertSame(2, MachineAgent::query()->count());

        $this->storeSnapshot($next);
        $this->travel(3)->minutes();
        $this->dispatch(new ReportMachineCommand($old->id, $key, MachineReadingData::validateAndCreate($report)));

        $backData = new MoveMachineAgentData('Laptop 1', useSavedSnapshot: true);
        $this->dispatch(new MoveMachineAgentCommand($next->id, $backData));
        $this->dispatch(new AdvanceMachineMoveCommand($next->id, $old->id, $chat->id));

        $backHome = MachineAgent::query()->onMachine($old->id)->latest('id')->firstOrFail();

        $this->assertSame($backHome->run_id, $updated->refresh()->driver_run_id);
        $this->assertSame($chat->version + 2, $updated->version);
        $this->assertFalse($runs->findById($next->run_id)->get()->isActive());
        $this->assertTrue($runs->findById($backHome->run_id)->get()->isActive());
    }

    public function test_an_offline_source_holds_the_move_until_its_user_allows_the_saved_copy(): void
    {
        Queue::fake([PackProjectBundle::class]);

        [$source, $destination] = $this->movingAgent();
        $advance = new AdvanceMachineMoveCommand($source->id, $destination->id, $source->terminal_chat_id);

        $this->storeSnapshot($source);
        $this->travel(3)->minutes();
        $this->reportFor($destination);
        $this->dispatch($advance);

        $this->assertSame(MachineAgentState::Moving, $source->refresh()->state);
        $this->assertSame(1, MachineAgent::query()->count());
    }

    public function test_a_move_that_was_stopped_opens_nothing_at_the_destination(): void
    {
        Queue::fake([PackProjectBundle::class]);

        [$source, $destination] = $this->movingAgent();

        $this->storeSnapshot($source);
        $this->dispatch(new StopMachineAgentCommand($source->id));
        $this->dispatch(new AdvanceMachineMoveCommand($source->id, $destination->id, $source->terminal_chat_id));

        $this->assertTrue($source->refresh()->move->isEmpty());
        $this->assertSame(1, MachineAgent::query()->count());
    }

    /**
     * An agent on Laptop 1 whose user asked to move it to Laptop 2, and that machine.
     *
     * @return array{MachineAgent, MachineResource}
     */
    private function movingAgent(): array
    {
        $parent = $this->startedChat();
        $start = $this->startOnMachine($this->onlineMachine('Laptop 1'), $parent);
        $destination = $this->onlineMachine('Laptop 2');

        $this->asActor($parent->actorId, fn () => $this->dispatch($start));

        $source = MachineAgent::query()->sole();

        $this->dispatch(new MoveMachineAgentCommand($source->id, new MoveMachineAgentData('Laptop 2')));

        return [$source, $destination];
    }

    /**
     * Has the worker of the machine check in, so it is online again.
     */
    private function reportFor(MachineResource $machine): void
    {
        $reading = MachineReadingData::validateAndCreate($this->machineReading(str_repeat('a', 32)));

        $this->dispatch(new ReportMachineCommand($machine->id, $this->machineKey($machine->id), $reading));
    }
}
