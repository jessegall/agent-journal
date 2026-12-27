<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Projects\Commands\RecordProjectBundle\RecordProjectBundleCommand;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Data\BundleManifestData;
use Domain\Projects\Dto\PackedBundle;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\Jobs\PackProjectBundle;
use Domain\Terminals\Commands\AdvanceMachineMove\AdvanceMachineMoveCommand;
use Domain\Terminals\Commands\MoveMachineAgent\MoveMachineAgentCommand;
use Domain\Terminals\Commands\ReportMachine\ReportMachineCommand;
use Domain\Terminals\Data\MachineReadingData;
use Domain\Terminals\Data\MoveMachineAgentData;
use Domain\Terminals\Enums\MachineAgentState;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AdvanceMachineMoveCommand::class)]
final class AdvanceMachineMoveTest extends EngineTestCase
{
    use OffersMachines;
    use StartsTerminalChats;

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

        $back = new MoveMachineAgentData('Laptop 1', useSavedSnapshot: true);
        $this->dispatch(new MoveMachineAgentCommand($next->id, $back));
        $this->dispatch(new AdvanceMachineMoveCommand($next->id, $old->id, $chat->id));

        $backHome = MachineAgent::query()->onMachine($old->id)->latest('id')->firstOrFail();

        $this->assertSame($backHome->run_id, $updated->refresh()->driver_run_id);
        $this->assertSame($chat->version + 2, $updated->version);
        $this->assertFalse($runs->findById($next->run_id)->get()->isActive());
        $this->assertTrue($runs->findById($backHome->run_id)->get()->isActive());
    }

    /**
     * Records a snapshot after the transfer checker verified the uploaded file.
     */
    private function storeSnapshot(MachineAgent $source): void
    {
        $projects = $this->domain(ProjectsApi::class);
        $bundle = $projects->openBundle(
            $source->project_id,
            $source->run_id,
            $source->run_id,
            'journal/snapshot-fixture',
            BundleSource::Snapshot,
        );

        $manifest = BundleManifestData::from(['bytes' => 3, 'digest' => hash('sha256', 'git')]);
        $packed = new Some(new PackedBundle(str_repeat('1', 40), $manifest));
        $this->dispatch(new RecordProjectBundleCommand($source->project_id, $bundle->id, $packed));
    }
}
