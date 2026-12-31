<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Runners;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\RelayDriver;
use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Mcp\JournalServer;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Mcp\Tools\StartChatTool;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\StartAgent\StartAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\NewAgentData;
use Domain\Core\Agents\Dto\OnMachine;
use Domain\Core\Agents\Dto\StartedAgent;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\EndLateStarts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Machines\Commands\ChangeMachineLimit\ChangeMachineLimitCommand;
use Domain\Machines\Data\ChangeMachineLimitData;
use Domain\Machines\Enums\MachineStatus;
use Domain\Machines\Models\Machine;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\DriverChoiceData;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\RecordProjectBundle\RecordProjectBundleCommand;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Data\BundleManifestData;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Dto\PackedBundle;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\Jobs\PackProjectBundle;
use Domain\Projects\ProjectBundleFilters;
use Domain\Projects\Tests\Support\SeedsStorage;
use Domain\Terminals\Commands\ReportMachine\ReportMachineCommand;
use Domain\Terminals\Data\MachineReadingData;
use Domain\Terminals\Dto\FromSnapshot;
use Domain\Terminals\Enums\MachineAgentState;
use Domain\Terminals\Exceptions\MachineStartRefused;
use Domain\Terminals\Exceptions\TerminalChatRefused;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Runners\MachineStartDriver;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Domain\Terminals\Tests\Concerns\SignsInOnMachines;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(MachineStartDriver::class)]
final class MachineStartDriverTest extends EngineTestCase
{
    use OffersMachines;
    use SeedsStorage;
    use SignsInOnMachines;
    use StartsTerminalChats;

    public function test_private_chat_ownership_checks_only_the_given_participants(): void
    {
        $owner = $this->actor();
        $member = $this->agentActor();
        $reader = $this->app->make(ActorUserReader::class);
        $members = [$owner->actorId(), $member->actorId()];
        $bindings = [];
        $record = false;

        DB::listen(static function (QueryExecuted $query) use (&$bindings, &$record): void {
            if ($record && str_contains($query->sql, '"agents"')) {
                $bindings[] = count($query->bindings);
            }
        });

        $record = true;

        $this->assertTrue($reader->allUnder($owner->actorId(), $members));

        $record = false;
        $first = $bindings;

        foreach (range(1, 5) as $number) {
            $this->agentActor();
        }

        $bindings = [];
        $record = true;

        $this->assertTrue($reader->allUnder($owner->actorId(), $members));

        $record = false;

        $this->assertNotEmpty($first);
        $this->assertSame($first, $bindings);
    }

    public function test_a_verified_commit_can_start_on_the_other_machine_while_its_source_is_away(): void
    {
        Queue::fake([PackProjectBundle::class]);

        $parent = $this->startedChat();
        $chat = TerminalChat::query()->forRun($parent->id)->firstOrFail();
        $projects = $this->domain(ProjectsApi::class);
        $bundle = $projects->openBundle($chat->project_id, $parent->id, $parent->id, 'journal/source', BundleSource::Terminal);
        $commit = str_repeat('5', 40);

        $manifest = BundleManifestData::from([
            'bytes' => 3,
            'digest' => hash('sha256', 'git'),
        ]);

        $packed = new Some(new PackedBundle($commit, $manifest));

        $this->dispatch(new RecordProjectBundleCommand($chat->project_id, $bundle->id, $packed));

        $this->travel(3)->minutes();

        $machine = $this->onlineMachine('Laptop 2');
        $command = $this->startOnMachine($machine, $parent, new Some($commit));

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
        $this->assertSame($started->agent->actorId, $run->actorId);
        $this->assertSame(RelayDriver::class, $run->driver);
        $this->assertSame(MachineAgentState::Preparing, $work->state);
        $this->assertStringStartsWith('journal/reader-', $work->start['branch']);
    }

    public function test_a_machine_start_waits_for_its_machine_and_is_ended_once_it_took_too_long_there(): void
    {
        $parent = $this->startedChat();
        $machine = $this->onlineMachine();
        $command = $this->startOnMachine($machine, $parent);
        $started = $this->asActor($parent->actorId, fn () => $this->dispatch($command));
        $work = MachineAgent::query()->sole();
        $chat = TerminalChat::query()->forRun($work->run_id)->sole();

        $this->travel(1)->hours();

        $this->app->call([new EndLateStarts(), 'handle']);

        $this->assertTrue($work->refresh()->ended_at->isEmpty());
        $this->assertNotSame(MachineAgentState::Stopping, $work->state);

        $agents = $this->domain(AgentsApi::class);

        $agents->recordStartStep($started->agent->actorId, $chat->inbox_id, StartStep::StartDriver);

        $this->travel(5)->minutes();

        $this->app->call([new EndLateStarts(), 'handle']);

        $this->assertSame(MachineAgentState::Stopped, $work->refresh()->state);
        $this->assertTrue($this->app->make(DriverRunStore::class)->findOrFailById($work->run_id)->isEnded);

        $report = $this->machineReading(str_repeat('a', 32));

        $report['running'] = [$work->run_id];

        $reading = MachineReadingData::validateAndCreate($report);
        $reply = $this->dispatch(new ReportMachineCommand($machine->id, $this->machineKey($machine->id), $reading));

        $this->assertContains($work->run_id, $reply->stops);
        $this->assertTrue($reply->start->isEmpty());
    }

    public function test_another_project_receives_the_branch_from_its_own_copy(): void
    {
        Queue::fake([PackProjectBundle::class]);

        $parent = $this->startedChat();
        $data = CreateProjectData::new(name: 'Atlas', folder: '/projects/atlas');
        $project = $this->dispatch(new CreateProjectCommand($data));
        $machine = $this->onlineMachine('Laptop 2');
        $commit = str_repeat('5', 40);
        $command = $this->startOnMachine($machine, $parent, new Some($commit), new Some($project->id));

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
        $commit = new Some(str_repeat('5', 40));
        $command = $this->startOnMachine($machine, $parent, $commit, new Some($project->id));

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

        $report = [
            ...$this->machineReading(str_repeat('a', 32)),
            'drivers' => [],
        ];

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

    public function test_any_prefers_the_roomier_machine_and_then_uses_the_one_still_free(): void
    {
        $parent = $this->startedChat();
        $small = $this->onlineMachine('Laptop 1');
        $large = $this->onlineMachine('Laptop 2');
        $data = ChangeMachineLimitData::validateAndCreate(['agentsAtOnce' => 1]);

        $this->dispatch(new ChangeMachineLimitCommand($small->id, $data));

        $first = $this->startAnywhere($parent);

        $this->assertStringContainsString('Laptop 2', $first->conversation()->placement->get());
        $this->assertSame($large->id, MachineAgent::query()->sole()->machine_id);

        $second = $this->startAnywhere($parent);
        $last = $this->startAnywhere($parent);

        $this->assertStringContainsString('Laptop 1', $second->conversation()->placement->get());
        $this->assertStringContainsString('Laptop 2', $last->conversation()->placement->get());
        $this->assertSame(1, MachineAgent::query()->onMachine($small->id)->count());
        $this->assertThrows(fn () => $this->startAnywhere($parent), MachineStartRefused::class);
    }

    public function test_any_refuses_when_the_only_eligible_machine_is_offline(): void
    {
        $parent = $this->startedChat();

        $this->onlineMachine();
        $this->travel(2)->minutes();

        $this->assertThrows(fn () => $this->startAnywhere($parent), MachineStartRefused::class);
        $this->assertDatabaseCount('machine_agents', 0);
    }

    #[WritesRecords('A machine that another start fills between two reads.')]
    public function test_any_leaves_a_machine_that_fills_up_after_the_machines_were_ranked(): void
    {
        $parent = $this->startedChat();
        $atlas = $this->onlineMachine('Atlas');
        $birch = $this->onlineMachine('Birch');
        $isFilled = false;

        // Another start takes the last place of Atlas after the machines were ranked and before one is read again.
        DB::listen(function (QueryExecuted $query) use (&$isFilled, $atlas): void {
            if (! $isFilled && str_contains($query->sql, 'from "machines"')) {
                $isFilled = true;

                Machine::query()->whereKey($atlas->id)->update(['agents_at_once' => 0]);
            }
        });

        $started = $this->startAnywhere($parent);

        $this->assertStringContainsString('Birch', $started->conversation()->placement->get());
        $this->assertSame($birch->id, MachineAgent::query()->sole()->machine_id);
    }

    public function test_a_move_that_is_no_longer_what_was_ready_opens_nothing(): void
    {
        $parent = $this->startedChat();
        $machine = $this->onlineMachine('Laptop 2');
        $started = $this->asActor($parent->actorId, fn (): StartedAgent => $this->dispatch($this->startOnMachine($machine, $parent)));
        $work = MachineAgent::query()->sole();
        $chat = TerminalChat::query()->forRun($work->run_id)->sole();
        $stale = new FromSnapshot($work->id, $work->run_id, $machine->id, str_repeat('5', 40), $chat->version + 1);
        $agents = $this->domain(AgentsApi::class);
        $resume = static fn (): StartedAgent => $agents->resume($stale, $started->agent->id, $chat->inbox_id);

        $this->assertThrows(
            fn () => $this->asActor($chat->owner_id, $resume),
            static fn (TerminalChatRefused $refused): bool => $refused->refusal === 'terminal_chat.changed',
        );

        $this->assertDatabaseCount('machine_agents', 1);
        $this->assertSame($work->run_id, $chat->fresh()->driver_run_id);
    }

    public function test_a_chat_may_ask_for_any_machine_of_its_user(): void
    {
        Queue::fake([PackProjectBundle::class]);

        $user = $this->actor();
        $project = $this->readyProject()->id;
        $machine = $this->onlineMachine('Laptop 2');

        $command = new CreateChatCommand(
            $this->codexAccount('Work'),
            CreateChatData::new('Fixture review', 'gpt-6-luna', 'low'),
            new Some($project),
            machine: new Some(OnMachine::ANY),
            requestKey: new Some('a-key-of-the-form'),
        );

        $started = $this->dispatch($command);
        $again = $this->dispatch($command);
        $chat = TerminalChat::query()->forAgent($started->agentActorId)->sole();

        $this->assertStringContainsString('Laptop 2', $started->placement->get());
        $this->assertTrue($again->placement->isSameAs($started->placement));
        $this->assertSame($machine->id, MachineAgent::query()->sole()->machine_id);
        $this->assertSame([$user->actorId(), $project], [$chat->owner_id, $chat->project_id]);
    }

    /**
     * The agent the parent starts on whichever machine has the most room.
     */
    private function startAnywhere(DriverRunContract $parent): StartedAgent
    {
        $place = new OnMachine(OnMachine::ANY, new Some($parent->origin()));

        return $this->asActor($parent->actorId, fn (): StartedAgent => $this->dispatch(self::startAt($place)));
    }

    public function test_new_chat_offers_and_uses_the_users_machine(): void
    {
        Queue::fake([PackProjectBundle::class]);

        $this->actor();

        $project = $this->readyProject()->id;
        $machine = $this->onlineMachine('Laptop 2');

        $this->get(route('chats.new'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('machineOptions', 1)
            ->where('machineOptions.0.name', 'Laptop 2')
            ->where('machineOptions.0.drivers', ['codex'])
            ->where('machineOptions.0.reason', null));

        $response = $this->post('/chats', [
            'body' => 'Check the fixtures.',
            'label' => 'Fixture review',
            'account' => $this->codexAccount('Work'),
            'model' => 'gpt-6-luna',
            'effort' => 'low',
            'project' => $project,
            'machine' => 'Laptop 2',
        ]);

        $copy = MachineAgent::query()->onMachine($machine->id)->sole();
        $chat = TerminalChat::query()->whereKey($copy->terminal_chat_id)->firstOrFail();
        $runs = $this->app->make(DriverRunStore::class);

        $response->assertRedirect(route('chats.show', $chat->inbox_id));
        $this->assertSame($project, $copy->project_id);
        $this->assertTrue($chat->parent_actor_id->isEmpty());
        $this->assertSame(RelayDriver::class, $runs->findById($copy->run_id)->get()->driver);
        Queue::assertPushed(PackProjectBundle::class);
    }

    public function test_new_chat_keeps_the_chosen_transferable_account_on_the_machine(): void
    {
        Queue::fake([PackProjectBundle::class]);

        $this->actor();

        $accountId = $this->claudeAccount('Work');
        $project = $this->readyProject()->id;

        $this->onlineMachine('Laptop 2');

        $this->post('/chats', [
            'body' => 'Check the fixtures.',
            'label' => 'Fixture review',
            'account' => $accountId,
            'model' => 'haiku',
            'effort' => 'low',
            'project' => $project,
            'machine' => 'Laptop 2',
        ])->assertRedirect();

        $chat = TerminalChat::query()->whereKey(MachineAgent::query()->sole()->terminal_chat_id)->sole();
        $agent = $this->domain(AgentsApi::class)->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get();

        $this->assertSame($accountId, $agent->accountId);
    }

    public function test_new_chat_keeps_a_machine_that_is_offline_in_the_list_and_says_so(): void
    {
        $this->actor();
        $this->onlineMachine('Laptop 2');
        $this->offerMachine();

        $this->travel(1)->hours();

        $this->get(route('chats.new'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('machineOptions', 1)
            ->where('machineOptions.0.name', 'Laptop 2')
            ->where('machineOptions.0.reason', MachineStatus::Offline->label()));
    }

    public function test_chats_create_places_the_new_conversation_on_the_named_machine(): void
    {
        Queue::fake([PackProjectBundle::class]);

        $parent = $this->startedChat();
        $current = TerminalChat::query()->forRun($parent->id)->firstOrFail();
        $project = $this->readyProject()->id;
        $machine = $this->onlineMachine('Laptop 2');
        $agent = $this->app->make(ActorResolver::class)->actorOf($parent->actorId);

        $this->asActor($agent, function () use ($agent, $current, $project): void {
            $this->workInRun($agent, $current->inbox_id);

            JournalServer::tool(StartChatTool::class, [
                'title' => 'Fixture review',
                'message' => 'Check the fixtures.',
                'project' => $project,
                'machine' => 'Laptop 2',
            ])->assertHasNoErrors();
        });

        $copy = MachineAgent::query()->onMachine($machine->id)->sole();
        $chat = TerminalChat::query()->whereKey($copy->terminal_chat_id)->firstOrFail();

        $this->assertSame($project, $chat->project_id);
        $this->assertNotSame($current->agent_actor_id, $chat->agent_actor_id);
        $this->assertTrue($chat->parent_actor_id->isEmpty());
    }

    public function test_claude_works_there_on_the_newest_account_whose_token_signs_in_anywhere(): void
    {
        $parent = $this->startedChat();
        $accountId = $this->claudeAccount('Work');

        $this->claudeAccount('Renewed by its driver', ['refreshToken' => 'renews-it']);

        $this->onlineMachine('Laptop 2');

        $started = $this->asActor($parent->actorId, fn (): StartedAgent => $this->dispatch(self::claudeAt($parent)));

        $this->assertSame($accountId, $started->agent->accountId);
    }

    public function test_claude_without_such_an_account_is_refused_there_and_leaves_nothing(): void
    {
        $parent = $this->startedChat();
        $renewed = $this->claudeAccount('Renewed by its driver', ['refreshToken' => 'renews-it']);

        $this->onlineMachine('Laptop 2');

        foreach ([new None(), new Some($renewed)] as $chosen) {
            $this->assertRefused(
                'machine_account_missing',
                fn () => $this->asActor($parent->actorId, fn () => $this->dispatch(self::claudeAt($parent, $chosen))),
            );
        }

        $this->assertDatabaseCount('machine_agents', 0);
        $this->assertDatabaseCount('agents', 1);
    }

    public function test_codex_works_there_on_the_sign_in_of_that_machine_also_when_another_was_chosen(): void
    {
        Queue::fake([PackProjectBundle::class]);

        $this->actor();

        $this->onlineMachine('Laptop 2');

        $started = $this->dispatch(new CreateChatCommand(
            $this->codexAccount('Work'),
            CreateChatData::new('Fixture review', 'gpt-6-luna', 'low'),
            new Some($this->readyProject()->id),
            machine: new Some('Laptop 2'),
        ));

        $agent = $this->domain(AgentsApi::class)->findFirst(AgentFilters::forActors($started->agentActorId))->get();

        $this->assertTrue($this->domain(AccountsApi::class)->findOrFailById($agent->accountId)->isLocal);
    }

    public function test_an_agent_on_its_users_own_sign_in_starts_a_chat_there_on_an_account_of_the_journal(): void
    {
        Queue::fake([PackProjectBundle::class]);

        $parent = $this->startedClaudeChat();
        $current = TerminalChat::query()->forRun($parent->id)->firstOrFail();
        $project = $this->readyProject()->id;
        $agent = $this->app->make(ActorResolver::class)->actorOf($parent->actorId);

        $this->onlineMachine('Laptop 2');

        $create = function (string $title) use ($agent, $current, $project): TestResponse {
            return $this->asActor($agent, function () use ($agent, $current, $project, $title): TestResponse {
                $this->workInRun($agent, $current->inbox_id);

                return JournalServer::tool(StartChatTool::class, [
                    'title' => $title,
                    'message' => 'Check the fixtures.',
                    'project' => $project,
                    'machine' => 'Laptop 2',
                ]);
            });
        };

        $create('Too early')->assertHasErrors();

        $this->assertDatabaseCount('machine_agents', 0);

        $accountId = $this->asActor($current->owner_id, fn (): string => $this->claudeAccount('Work'));

        $create('Fixture review')->assertHasNoErrors();

        $copy = MachineAgent::query()->sole();
        $chat = TerminalChat::query()->whereKey($copy->terminal_chat_id)->firstOrFail();
        $started = $this->domain(AgentsApi::class)->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get();

        $this->assertSame($accountId, $started->accountId);
    }

    public function test_a_machine_chat_uses_the_profiles_other_driver_when_the_first_has_no_account(): void
    {
        Queue::fake([PackProjectBundle::class]);

        $parent = $this->startedChat();
        $current = TerminalChat::query()->forRun($parent->id)->sole();
        $project = $this->readyProject()->id;
        $agent = $this->app->make(ActorResolver::class)->actorOf($parent->actorId);

        $this->onlineMachine('Laptop 2');

        $alternative = DriverChoiceData::from([
            'driver' => 'codex',
            'model' => 'gpt-6-luna',
            'effort' => 'low',
        ]);

        $data = CreateProfileData::new('Reviewer', new ClaudeAccountProvider(), 'haiku', 'Review.', choices: [
            $alternative,
        ]);

        $profile = $this->dispatch(new CreateProfileCommand($data));

        $this->asActor($agent, function () use ($agent, $current, $project, $profile): void {
            $this->workInRun($agent, $current->inbox_id);

            JournalServer::tool(StartChatTool::class, [
                'title' => 'Review',
                'message' => 'Check the fixtures.',
                'project' => $project,
                'machine' => 'Laptop 2',
                'profile' => $profile->id,
            ])->assertHasNoErrors();
        });

        $chat = TerminalChat::query()->whereKey(MachineAgent::query()->sole()->terminal_chat_id)->sole();
        $started = $this->domain(AgentsApi::class)->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get();

        $this->assertSame(RelayDriver::class, $started->driver);
    }

    /**
     * The start of a Claude agent for the parent on Laptop 2, on the account when one is chosen.
     *
     * @param  DriverRunContract  $parent
     * @param  Option<string>  $chosen
     * @return StartAgentCommand
     */
    private static function claudeAt(DriverRunContract $parent, Option $chosen = new None()): StartAgentCommand
    {
        $data = NewAgentData::new(new ClaudeAccountProvider()->key(), 'haiku', 'low', 'Reader', accountId: $chosen);

        return new StartAgentCommand(new OnMachine('Laptop 2', new Some($parent->origin())), $data);
    }

    /**
     * @param  string  $code
     * @param  \Closure(): mixed  $dispatch
     */
    private function assertRefused(string $code, \Closure $dispatch): void
    {
        try {
            $dispatch();

            $this->fail('The machine accepted the start.');
        } catch (MachineStartRefused $refusal) {
            $this->assertSame($code, $refusal->refusal);
        }
    }
}
