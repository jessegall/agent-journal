<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Drivers\Codex\RelayDriver;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Core\Agents\Dto\MachineAgentStart;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\RecordProjectBundle\RecordProjectBundleCommand;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Data\BundleManifestData;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Dto\PackedBundle;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\Jobs\PackProjectBundle;
use Domain\Projects\ProjectBundleFilters;
use Domain\Terminals\Commands\ChangeMachineLimit\ChangeMachineLimitCommand;
use Domain\Terminals\Commands\ReportMachine\ReportMachineCommand;
use Domain\Terminals\Commands\StartMachineAgent\StartMachineAgentCommand;
use Domain\Terminals\Data\ChangeMachineLimitData;
use Domain\Terminals\Data\MachineReadingData;
use Domain\Terminals\Enums\MachineAgentState;
use Domain\Terminals\Exceptions\MachineRefused;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartMachineAgentCommand::class)]
final class StartMachineAgentTest extends EngineTestCase
{
    use OffersMachines;
    use StartsTerminalChats;

    public function test_a_verified_commit_can_start_on_the_other_machine_while_its_source_is_away(): void
    {
        Queue::fake([PackProjectBundle::class]);

        $parent = $this->startedChat();
        $chat = TerminalChat::query()->forRun($parent->id)->firstOrFail();
        $projects = $this->domain(ProjectsApi::class);
        $bundle = $projects->openBundle($chat->project_id, $parent->id, $parent->id, 'journal/source', BundleSource::Terminal);
        $commit = str_repeat('5', 40);
        $manifest = BundleManifestData::from(['bytes' => 3, 'digest' => hash('sha256', 'git')]);
        $packed = new Some(new PackedBundle($commit, $manifest));
        $this->dispatch(new RecordProjectBundleCommand($chat->project_id, $bundle->id, $packed));

        $this->travel(3)->minutes();
        $machine = $this->onlineMachine('Laptop 2');
        $options = $this->startOnMachine($machine, $parent)->start->options;
        $start = new MachineAgentStart('Laptop 2', $parent->origin(), $options, new Some($commit));
        $command = new StartMachineAgentCommand($machine->id, $start);

        $this->asActor($parent->actorId, fn () => $this->dispatch($command));

        $source = MachineAgent::query()->sole();
        $filters = ProjectBundleFilters::forProject($chat->project_id)->only($source->outbound_bundle_id->get());
        $outbound = $projects->findBundles($filters)->sole();

        $this->assertSame(BundleSource::Depot, $outbound->source);
        $this->assertSame($commit, $outbound->requestedCommit->get());
    }

    public function test_a_private_chat_reserves_a_separate_headless_run_on_its_users_machine(): void
    {
        $parent = $this->startedChat();
        $machine = $this->onlineMachine();
        $command = $this->startOnMachine($machine, $parent);

        $started = $this->asActor($parent->actorId, fn () => $this->dispatch($command));

        $work = MachineAgent::query()->sole();
        $run = $this->app->make(DriverRunStore::class)->findById($work->run_id)->get();
        $this->assertSame($machine->id, $work->machine_id);
        $this->assertSame($parent->id, $work->source_run_id);
        $this->assertSame($started->agentActorId, $run->actorId);
        $this->assertSame(RelayDriver::class, $run->driver);
        $this->assertSame(MachineAgentState::Preparing, $work->state);
        $this->assertStringStartsWith('journal/reader-', $work->start['branch']);
    }

    public function test_another_project_receives_the_branch_from_its_own_copy(): void
    {
        Queue::fake([PackProjectBundle::class]);

        $parent = $this->startedChat();
        $data = CreateProjectData::new(name: 'Atlas', folder: '/projects/atlas');
        $project = $this->dispatch(new CreateProjectCommand($data));
        $machine = $this->onlineMachine('Laptop 2');
        $options = $this->startOnMachine($machine, $parent)->start->options;
        $commit = str_repeat('5', 40);
        $start = new MachineAgentStart('Laptop 2', $parent->origin(), $options, new Some($commit), new Some($project->id));
        $command = new StartMachineAgentCommand($machine->id, $start);

        $this->asActor($parent->actorId, fn () => $this->dispatch($command));

        $work = MachineAgent::query()->sole();
        $filters = ProjectBundleFilters::forProject($project->id);
        $bundles = $this->domain(ProjectsApi::class)->findBundles($filters);
        $outbound = $bundles->firstWhere('id', $work->outbound_bundle_id->get());
        $return = $bundles->firstWhere('id', $work->return_bundle_id->get());

        $this->assertSame($project->id, $work->project_id);
        $this->assertSame(BundleSource::Project, $outbound->source);
        $this->assertSame($commit, $outbound->requestedCommit->get());
        $this->assertSame($work->run_id, $outbound->readerRunId);
        $this->assertSame(BundleSource::ProjectReturn, $return->source);
        $this->assertSame($work->run_id, $return->sourceRunId);
        $this->assertSame($outbound->branch, $return->branch);
    }

    public function test_an_agent_cannot_send_somebody_elses_project_to_the_machine(): void
    {
        $parent = $this->startedChat();
        $machine = $this->onlineMachine('Laptop 2');
        $outside = $this->newActor();
        $data = CreateProjectData::new(name: 'Atlas', folder: '/projects/atlas');
        $project = $this->asActor($outside, fn () => $this->dispatch(new CreateProjectCommand($data)));
        $options = $this->startOnMachine($machine, $parent)->start->options;
        $commit = new Some(str_repeat('5', 40));
        $start = new MachineAgentStart('Laptop 2', $parent->origin(), $options, $commit, new Some($project->id));
        $command = new StartMachineAgentCommand($machine->id, $start);

        $this->assertRefused('machine_project_missing', fn () => $this->asActor($parent->actorId, fn () => $this->dispatch($command)));
        $this->assertDatabaseCount('machine_agents', 0);
    }

    public function test_even_a_journal_owners_agent_cannot_start_on_somebody_elses_machine(): void
    {
        $this->actor();
        $machine = $this->onlineMachine();
        $parent = $this->startedChat();
        $this->makeOwner($this->current()->actor());
        $command = $this->startOnMachine($machine, $parent);

        $this->assertRefused('machine_missing', fn () => $this->asActor($parent->actorId, fn () => $this->dispatch($command)));
        $this->assertDatabaseCount('machine_agents', 0);
    }

    public function test_a_chat_with_another_user_cannot_send_work_to_the_machine(): void
    {
        $parent = $this->startedChat();
        $machine = $this->onlineMachine();
        $outside = $this->newActor();
        $inboxId = InboxSubject::inboxIdOf($parent->subject)->get();
        $this->domain(InboxesApi::class)->addMember($inboxId, $outside->actorId());
        $command = $this->startOnMachine($machine, $parent);

        $this->assertRefused('machine_shared_chat', fn () => $this->asActor($parent->actorId, fn () => $this->dispatch($command)));
        $this->assertDatabaseCount('machine_agents', 0);
    }

    public function test_a_machine_without_the_driver_gets_the_start_and_installs_it_first(): void
    {
        $parent = $this->startedChat();
        $machine = $this->onlineMachine();
        $report = [...$this->machineReading(str_repeat('a', 32)), 'drivers' => []];
        $reading = MachineReadingData::validateAndCreate($report);
        $this->dispatch(new ReportMachineCommand($machine->id, $this->machineKey($machine->id), $reading));
        $command = $this->startOnMachine($machine, $parent);

        $this->asActor($parent->actorId, fn () => $this->dispatch($command));

        $this->assertDatabaseCount('machine_agents', 1);
    }

    public function test_a_machine_whose_lease_expired_refuses_a_start(): void
    {
        $parent = $this->startedChat();
        $machine = $this->onlineMachine();
        $command = $this->startOnMachine($machine, $parent);
        $this->travel(2)->minutes();

        $this->assertRefused('machine_unavailable', fn () => $this->asActor($parent->actorId, fn () => $this->dispatch($command)));
        $this->assertDatabaseCount('machine_agents', 0);
    }

    public function test_two_reservations_cannot_take_the_same_last_place(): void
    {
        $parent = $this->startedChat();
        $machine = $this->onlineMachine();
        $data = ChangeMachineLimitData::validateAndCreate(['agentsAtOnce' => 1]);
        $this->dispatch(new ChangeMachineLimitCommand($machine->id, $data));
        $command = $this->startOnMachine($machine, $parent);

        $this->asActor($parent->actorId, fn () => $this->dispatch($command));

        $this->assertRefused('machine_full', fn () => $this->asActor($parent->actorId, fn () => $this->dispatch($command)));
        $this->assertDatabaseCount('machine_agents', 1);
    }

    public function test_room_without_enough_free_memory_does_not_allow_a_start(): void
    {
        $parent = $this->startedChat();
        $machine = $this->onlineMachine();
        $report = $this->machineReading(str_repeat('a', 32));
        $report['freeMemoryMegabytes'] = 512;
        $reading = MachineReadingData::validateAndCreate($report);
        $this->dispatch(new ReportMachineCommand($machine->id, $this->machineKey($machine->id), $reading));
        $command = $this->startOnMachine($machine, $parent);

        $this->assertRefused('machine_memory_short', fn () => $this->asActor($parent->actorId, fn () => $this->dispatch($command)));
        $this->assertDatabaseCount('machine_agents', 0);
    }

    /**
     * @param  \Closure(): mixed  $dispatch
     */
    private function assertRefused(string $code, \Closure $dispatch): void
    {
        try {
            $dispatch();
            $this->fail('The machine accepted the start.');
        } catch (MachineRefused $refusal) {
            $this->assertSame($code, $refusal->refusal);
        }
    }
}
