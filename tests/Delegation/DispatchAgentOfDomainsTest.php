<?php

declare(strict_types=1);

namespace Tests\Delegation;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Delegation\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Delegation\Contracts\DispatchExtension;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\Data\DispatchedAgentData;
use Domain\Delegation\Enums\DispatchPlace;
use Domain\Delegation\Exceptions\DelegationRefused;
use Domain\Machines\Commands\ChangeMachineLimit\ChangeMachineLimitCommand;
use Domain\Machines\Data\ChangeMachineLimitData;
use Domain\Machines\Resources\MachineResource;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Projects\Enums\CheckoutRole;
use Domain\Projects\Enums\WorkspaceMode;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\InspectFolder;
use Domain\Projects\Jobs\InspectStorage;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Tests\Support\SeedsStorage;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\Support\DispatchedTasks;
use Domain\Terminals\Exceptions\MachineStartRefused;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Domain\Terminals\Tests\Concerns\SignsInOnMachines;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Spatie\LaravelData\Optional;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DispatchAgentCommand::class)]
final class DispatchAgentOfDomainsTest extends EngineTestCase
{
    use DispatchesLocalAgents;
    use OffersMachines;
    use RecordsNativeChildren;
    use ResolvesMessages;
    use SeedsInbox;
    use SeedsStorage;
    use SeedsToolkitImages;
    use SignsInOnMachines;

    public function test_a_child_on_the_users_machine_that_names_a_commit_starts_its_copy_there(): void
    {
        $parent = $this->startedParent();
        $commit = str_repeat('c', 40);
        $profile = $this->criticProfile(['read', 'write']);
        $data = DispatchAgentData::new('Ada', 'Judge the plan.', commit: $commit);

        $receipt = $this->dispatchedFrom($parent, $profile->id, $data);

        [$start] = $this->startsOf($parent);

        $this->assertSame([$commit, true], [$start->startCommit->getOrElse(''), $start->branch->isDefined()]);
        $this->assertTrue($receipt->checkout->isEmpty());
        $this->assertDatabaseCount('project_checkouts', 0);
    }

    public function test_a_child_with_an_image_goes_to_a_container_which_needs_a_folder_the_journal_reaches(): void
    {
        $parent = $this->startedParent();

        $this->codexAccount('Work');

        $image = $this->createBuiltImage('Web tools');

        $this->assertThrows(fn () => $this->dispatchedInTerminal($parent, imageId: $image->id), ProjectRefused::class);

        $this->assertSame([], $this->startsOf($parent));
        $this->assertDatabaseCount('toolkit_image_choices', 0);
    }

    #[TestWith([new ClaudeAccountProvider(), 'haiku', ['read']])]
    #[TestWith([new CodexAccountProvider(), 'gpt-6-luna', ['read']])]
    #[TestWith([new ClaudeAccountProvider(), 'haiku', ['read', 'write']])]
    #[TestWith([new CodexAccountProvider(), 'gpt-6-luna', ['read', 'write']])]
    public function test_a_child_without_a_window_in_its_own_copy_starts_one_in_a_container(
        AccountProvider $provider,
        string $model,
        array $tools,
    ): void {
        $this->offerSharedFolder();

        $parent = $this->startedParent();

        $this->codexAccount('Work');

        $this->app->make(Dispatcher::class)->dispatchSync(new InspectStorage($parent->project_id));

        $image = $this->createBuiltImage('Web tools');
        $lead = $this->dispatchedBy($parent, ['read', 'write'], $provider, $model, startsAgents: true);
        $leadActorId = Agent::query()->findOrFail($lead->agentId)->actor_id;
        $run = DriverRun::query()->where('actor_id', $leadActorId)->sole();
        $call = new HookCall(HookType::SessionStarted->value, ['cwd' => '/copies/ada'], ToolType::Other);

        $this->dispatch(new RecordHookCallCommand($run->id, $call, HookResponse::neutral()));

        $profile = $this->dispatch(new CreateProfileCommand(CreateProfileData::new(
            name: 'Helper',
            driver: new CodexAccountProvider(),
            model: 'gpt-6-luna',
            brief: 'Help.',
            effort: 'low',
            access: ProfileAccessData::from(['tools' => $tools]),
        )));

        $data = DispatchAgentData::new('Bo', 'Judge the tests.', image: $image->id);
        $command = new DispatchAgentCommand($profile->id, $data);

        $receipt = $this->asActor($leadActorId, function () use ($run, $command): DispatchedAgentData {
            $this->app->make(CurrentRun::class)->enter($run->refresh()->asResource());

            return $this->dispatch($command);
        });

        $childActorId = Agent::query()->findOrFail($receipt->agentId)->actor_id;
        $checkout = ProjectCheckout::query()->activeOf($childActorId)->sole();

        $this->assertSame(TerminalChat::query()->forAgent($leadActorId)->sole()->project_id, $checkout->project_id);

        $this->assertSame(
            in_array('write', $tools, true) ? CheckoutRole::Ordinary : CheckoutRole::Reader,
            $checkout->role,
        );
    }

    public function test_the_same_request_gives_the_same_receipt_after_the_settings_of_the_child_changed(): void
    {
        $parent = $this->startedParent();
        $first = $this->dispatchedInTerminal($parent, ['read', 'write']);

        $child = Agent::query()->findOrFail($first->agentId);

        $child->model = 'haiku';

        $child->save();

        $profileId = (string) DB::table('profiles')->where('name', 'Critic')->value('id');
        $command = new DispatchAgentCommand($profileId, DispatchAgentData::new('Ada', 'Judge the plan.'));

        $again = $this->asActor($parent->agent_actor_id, function () use ($parent, $command): DispatchedAgentData {
            $this->app->make(CurrentRun::class)->enter($parent->driverRun->asResource());

            return $this->dispatch($command);
        });

        $this->assertSame(WorkspaceMode::Worktree, $first->workspaceMode);
        $this->assertEquals($first->toArray(), $again->toArray());
    }

    public function test_a_child_in_the_driver_of_a_terminal_starts_one_in_that_terminal_and_is_its_parent(): void
    {
        $terminal = $this->startedParent();
        $host = Agent::query()->forActorId($terminal->agent_actor_id)->sole()->asResource();
        $native = $this->startedChildOf($host, $terminal->driverRun->id);

        $this->dispatchedInTerminal($terminal);

        $this->startsOf($terminal);

        $profileId = (string) DB::table('profiles')->where('name', 'Critic')->value('id');
        $command = new DispatchAgentCommand($profileId, DispatchAgentData::new('Bo', 'Judge the tests.'));
        $run = $this->observedRunOf($native, $terminal->driverRun->id);

        $receipt = $this->asActor($native->actorId, function () use ($run, $command): DispatchedAgentData {
            $this->app->make(CurrentRun::class)->enter($run);

            return $this->dispatch($command);
        });

        $this->assertSame($native->id, $receipt->parentId);
        $this->assertSame($native->id, Agent::query()->findOrFail($receipt->agentId)->parent_id->get());
        $this->assertCount(1, $this->startsOf($terminal));

        $filters = InboxFilters::all()->withMembers()->only($receipt->inboxId);
        $chat = $this->domain(InboxesApi::class)->findMany($filters)[$receipt->inboxId];

        $this->assertContains($native->actorId, $chat->memberActorIds());
    }

    public function test_a_terminal_that_is_away_starts_no_child_in_a_container_instead(): void
    {
        $parent = $this->startedParent();

        $parent->is_connected = false;

        $parent->save();

        $this->assertThrows(
            fn () => $this->dispatchedInTerminal($parent),
            static fn (DelegationRefused $refused): bool => $refused->refusal === 'delegation.terminal_away',
        );

        $this->assertDatabaseCount('agent_assignments', 0);
    }

    public function test_a_child_asked_to_start_in_docker_does_so_though_its_parents_terminal_is_away(): void
    {
        $this->offerSharedFolder();

        $parent = $this->startedParent();

        $this->codexAccount('Work');

        $this->app->make(Dispatcher::class)->dispatchSync(new InspectStorage($parent->project_id));

        $parent->is_connected = false;

        $parent->save();

        $data = DispatchAgentData::new('Bo', 'Judge the plan.', startsIn: DispatchPlace::Docker);

        $this->dispatchedFrom($parent, $this->criticProfile()->id, $data);

        $this->assertDatabaseCount('agent_assignments', 1);
        $this->assertDatabaseCount('machine_agents', 0);
    }

    public function test_a_retry_of_a_child_on_any_machine_gives_the_first_one_also_when_another_has_more_room(): void
    {
        $parent = $this->startedParent();
        $first = $this->onlineMachine('Atlas');
        $profileId = $this->criticProfile()->id;
        $data = DispatchAgentData::new('Ada', 'Judge the plan.', requestKey: 'plan', machine: 'any');

        $started = $this->dispatchedFrom($parent, $profileId, $data);

        $this->onlineMachine('Birch');

        $again = $this->dispatchedFrom($parent, $profileId, $data);

        $this->assertStringContainsString('Atlas', $started->placement->get());
        $this->assertEquals($started->toArray(), $again->toArray());
        $this->assertSame($first->id, MachineAgent::query()->sole()->machine_id);
        $this->assertDatabaseCount('agent_assignments', 1);
        $this->assertDatabaseCount('messages', 1);
    }

    public function test_a_named_machine_without_a_free_place_is_refused_and_no_other_takes_the_child(): void
    {
        $parent = $this->startedParent();

        $this->limitTo($this->onlineMachine('Atlas'), 1);

        $this->onlineMachine('Birch');

        $profileId = $this->criticProfile()->id;
        $onAtlas = static fn (string $role): DispatchAgentData => DispatchAgentData::new($role, 'Judge the plan.', machine: 'Atlas');

        $this->dispatchedFrom($parent, $profileId, $onAtlas('Ada'));

        $this->assertThrows(
            fn () => $this->dispatchedFrom($parent, $profileId, $onAtlas('Bo')),
            static fn (MachineStartRefused $refused): bool => $refused->refusal === 'machine_full',
        );

        $this->assertDatabaseCount('machine_agents', 1);
        $this->assertDatabaseCount('agent_assignments', 1);
    }

    public function test_a_handover_that_fails_takes_back_the_child_its_message_and_its_place_on_the_machine(): void
    {
        $parent = $this->startedParent();

        $this->onlineMachine('Atlas');

        $profileId = $this->criticProfile()->id;
        $before = $this->startCounts();
        $data = DispatchAgentData::new('Ada', 'Judge the plan.', machine: 'Atlas');

        $this->failHandovers();

        $this->assertThrows(fn () => $this->dispatchedFrom($parent, $profileId, $data), RuntimeException::class);

        $this->assertSame($before, $this->startCounts());
    }

    #[TestWith([new ClaudeAccountProvider(), 'haiku'])]
    #[TestWith([new CodexAccountProvider(), 'gpt-6-luna'])]
    public function test_a_task_given_right_after_a_dispatch_starts_no_turn_of_a_container_agent_before_its_brief(
        AccountProvider $provider,
        string $model,
    ): void {
        $this->offerSharedFolder();

        $parent = $this->startedParent();

        $this->heldAccount($provider, 'Work');

        $this->app->make(Dispatcher::class)->dispatchSync(new InspectStorage($parent->project_id));

        $task = $this->taskFor($parent);
        $image = $this->createBuiltImage('Web tools');

        Queue::fake([ReplyToMessage::class, StartWithNotice::class]);

        $receipt = $this->dispatchedInTerminal($parent, imageId: $image->id, provider: $provider, model: $model);
        $actorId = Agent::query()->findOrFail($receipt->agentId)->actor_id;

        $this->giveTask($parent, $task, $actorId);

        $job = Queue::pushed(StartWithNotice::class)->sole();

        $this->app->call([$job, 'handle']);

        // A start that runs, waits or fails is recorded for its agent.
        $this->assertSame($actorId, $job->actorId);
        $this->assertSame(0, AgentStart::query()->forActorId($actorId)->count());
    }

    #[TestWith([new ClaudeAccountProvider(), 'haiku', new None()])]
    #[TestWith([new CodexAccountProvider(), 'gpt-6-luna', new None()])]
    #[TestWith([new ClaudeAccountProvider(), 'haiku', new Some('Atlas')])]
    #[TestWith([new CodexAccountProvider(), 'gpt-6-luna', new Some('Atlas')])]
    public function test_an_agent_on_a_users_machine_is_woken_only_once_its_brief_is_there_and_reads_it_first(
        AccountProvider $provider,
        string $model,
        Option $machine,
    ): void {
        $parent = $this->startedParent();

        // Another machine signs in to Claude only with a setup token.
        if ($provider instanceof ClaudeAccountProvider) {
            $this->claudeAccount('Work');
        } else {
            $this->heldAccount($provider, 'Work');
        }

        foreach ($machine as $name) {
            $this->onlineMachine($name);
        }

        $task = $this->taskFor($parent);

        Queue::fake([DeliverMessage::class]);

        $receipt = $this->dispatchedInTerminal(
            $parent,
            provider: $provider,
            model: $model,
            machine: $machine->getOrElse(new Optional()),
        );

        $actorId = Agent::query()->findOrFail($receipt->agentId)->actor_id;

        $this->giveTask($parent, $task, $actorId);

        $this->assertSame('', $this->hookOf($actorId, HookCall::ofHookType(HookType::WakeRequested)));

        $this->app->call([Queue::pushed(DeliverMessage::class)->sole(), 'handle']);

        $wake = $this->hookOf($actorId, HookCall::ofHookType(HookType::WakeRequested));

        $this->assertSame(JournalPrompt::of(__('agents.prompts.message_waiting')), $wake);

        $prompt = new HookCall('UserPromptSubmit', ['prompt' => $wake], ToolType::Other);
        $lines = $this->hookOf($actorId, $prompt);

        $this->assertStringContainsString('Judge the plan.', $lines);
        $this->assertSame(1, substr_count($lines, $task->title));
        $this->assertLessThan(strpos($lines, $task->title), strpos($lines, 'Judge the plan.'));
    }

    /**
     * A task of the agent of the chat, to give with a dispatch.
     */
    private function taskFor(TerminalChat $parent): TaskResource
    {
        $command = new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'Do it well.'));

        return $this->asActor($parent->agent_actor_id, fn (): TaskResource => $this->dispatch($command));
    }

    /**
     * Has the agent of the chat give its task to the child agent.
     */
    private function giveTask(TerminalChat $parent, TaskResource $task, string $childActorId): void
    {
        $tasks = $this->domain(TasksApi::class);

        $this->asActor($parent->agent_actor_id, static fn () => $tasks->assign($task->id, $childActorId));
    }

    /**
     * What the journal adds to the hook of the actor's driver.
     */
    private function hookOf(string $actorId, HookCall $call): string
    {
        return $this->dispatch(new ListenHookCommand($actorId, $call))->context->getOrElse('');
    }

    /**
     * Makes the folders of new projects ones containers can reach, and starts no agent for its messages.
     */
    private function offerSharedFolder(): void
    {
        config(['projects.host_folder' => '/projects']);

        Bus::fake([InspectFolder::class, PrepareProjectCheckout::class, ReplyToMessage::class]);

        $this->agentsDocker();
    }

    /**
     * The child agent the parent dispatches from its terminal.
     *
     * @param  TerminalChat  $parent
     * @param  list<string>  $tools
     * @param  string|Optional  $imageId
     * @param  AccountProvider  $provider
     * @param  string  $model
     * @param  string  $role
     * @param  string|Optional  $machine
     * @return DispatchedAgentData
     */
    private function dispatchedInTerminal(
        TerminalChat $parent,
        array $tools = ['read'],
        string|Optional $imageId = new Optional(),
        AccountProvider $provider = new CodexAccountProvider(),
        string $model = 'gpt-6-luna',
        string $role = 'Ada',
        string|Optional $machine = new Optional(),
    ): DispatchedAgentData {
        $profile = $this->criticProfile($tools, $provider, $model);
        $data = DispatchAgentData::new($role, 'Judge the plan.', image: $imageId, machine: $machine);

        return $this->dispatchedFrom($parent, $profile->id, $data);
    }

    /**
     * A new profile whose agents may use the tools.
     *
     * @param  list<string>  $tools
     * @param  AccountProvider  $provider
     * @param  string  $model
     * @return ProfileResource
     */
    private function criticProfile(
        array $tools = ['read'],
        AccountProvider $provider = new CodexAccountProvider(),
        string $model = 'gpt-6-luna',
    ): ProfileResource {
        return $this->dispatch(new CreateProfileCommand(CreateProfileData::new(
            name: 'Critic',
            driver: $provider,
            model: $model,
            brief: 'Judge it.',
            effort: 'low',
            access: ProfileAccessData::from(['tools' => $tools]),
        )));
    }

    /**
     * The receipt of a dispatch the parent makes in the run of its terminal.
     */
    private function dispatchedFrom(TerminalChat $parent, string $profileId, DispatchAgentData $data): DispatchedAgentData
    {
        return $this->asActor($parent->agent_actor_id, function () use ($parent, $profileId, $data): DispatchedAgentData {
            $this->app->make(CurrentRun::class)->enter($parent->driverRun->asResource());

            return $this->dispatch(new DispatchAgentCommand($profileId, $data));
        });
    }

    /**
     * Lets the machine run so many agents at once.
     */
    private function limitTo(MachineResource $machine, int $agentsAtOnce): void
    {
        $data = ChangeMachineLimitData::validateAndCreate(['agentsAtOnce' => $agentsAtOnce]);

        $this->dispatch(new ChangeMachineLimitCommand($machine->id, $data));
    }

    /**
     * Has the last step of a dispatch, the handover to the child agent, fail.
     */
    private function failHandovers(): void
    {
        $this->app->bind(DispatchedTasks::class, static fn (): DispatchExtension => new class implements DispatchExtension
        {
            #[Override]
            public function recordFor(DispatchAgentData $data, Actor $parent): Option
            {
                return new None();
            }

            #[Override]
            public function handOver(DispatchAgentData $data, Actor $child): void
            {
                throw new RuntimeException('The handover failed.');
            }
        });
    }

    /**
     * How many records a start leaves, by table.
     *
     * @return array<string, int>
     */
    private function startCounts(): array
    {
        $tables = [
            'agents',
            'actors',
            'inboxes',
            'messages',
            'agent_assignments',
            'driver_runs',
            'terminal_chats',
            'machine_agents',
        ];

        return array_combine($tables, array_map(static fn (string $table): int => DB::table($table)->count(), $tables));
    }
}
