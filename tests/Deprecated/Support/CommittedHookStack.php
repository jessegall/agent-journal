<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Commands\ProvisionActorInbox\ProvisionActorInboxCommand;
use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Deprecated\Actors\Contracts\CurrentActorSetter;
use App\Agents\AgentContext;
use App\Agents\Inputs\ShellCommandRequested;
use App\Agents\Inputs\StopRequested;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Agents\Models\AgentStackRecord;
use App\Agents\SignedCall;
use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\Drivers\Hooks\DriverCapability;
use App\Deprecated\Drivers\Hooks\DriverReplyShape;
use App\Deprecated\Drivers\Hooks\Enums\RewriteSupport;
use App\Deprecated\Drivers\Inputs\Dtos\StopDetail;
use App\Deprecated\Http\Hooks\AgentStateMachine;
use App\Deprecated\Processes\Contracts\ShellCommandParser;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Sessions\Commands\OpenSessionStack\OpenSessionStackCommand;
use App\Deprecated\Sessions\Commands\OpenSessionStack\OpenSessionStackHandler;
use App\Deprecated\Sessions\Enums\TransportProfileType;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\StackTransaction;
use App\Deprecated\Support\Inputs\Data\HookIdentity;
use App\Deprecated\Support\Storage\FrameRecord;
use Carbon\CarbonImmutable;
use Tests\Fixtures\Hooks\InMemoryTaskState;
use Tests\Fixtures\Hooks\InMemoryTaskStore;
use Tests\Fixtures\Hooks\ListedCommandParser;
use Tests\Fixtures\Hooks\MessageState;
use Tests\Fixtures\Hooks\RewriteState;
use Tests\Fixtures\Hooks\ScriptedState;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\RegistersTestStates;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\Support\TestProjectFactory;
use Tests\Deprecated\Support\TestStartAuthority;
use Tests\Deprecated\Support\TestActorFactory;

/**
 * Hook tests that commit real rows on the hook database: no wrapping transaction, every committed table emptied before
 * and after each test, the test state types, and a started stack for agent 1, session 10.
 */
trait CommittedHookStack
{
    use RefreshHookDatabase;
    use RegistersTestStates;

    protected InMemoryTaskStore $tasks;

    protected StackTarget $target;

    /**
     * @return array<int, string>
     */
    protected function connectionsToTransact(): array
    {
        return [];
    }

    protected function setUpCommittedHookStack(): void
    {
        $this->emptyTables(...self::committedTables());
        config(['journal.processes.runner' => true]);
        $this->target = $this->startedTarget();
        $this->tasks = new InMemoryTaskStore([42, 43]);
        $this->app->instance(InMemoryTaskStore::class, $this->tasks);
        $this->app->scoped(ShellCommandParser::class, fn () => new ListedCommandParser());
        $this->registerTestState('test.tasks', InMemoryTaskState::class);
        $this->registerTestState('guide', ScriptedState::class);
        $this->registerTestState('test.messaging', MessageState::class);
        $this->registerTestState('test.rewriting', RewriteState::class);
        $this->journal->actAsAgentOf($this->target);
        $this->app->make(StackTransaction::class)->run(
            fn () => $this->app->make(OpenSessionStackHandler::class)->handle(new OpenSessionStackCommand($this->target->sessionId)),
        );
        $this->journal->installProfiles();
    }

    /**
     * Agent 1 with its active session 10, as rows, so a command that resolves the session finds it; a row a test left
     * behind is reused.
     */
    private function startedTarget(): StackTarget
    {
        $agent = Agent::query()->find(TestId::of(1)) ?? new Agent()->forceFill([
            'name' => 'Hook agent',
            'profile_key' => null,
            'project_id' => TestProjectFactory::local()->id,
        ]);
        $agent->id = TestId::of(1);
        $agent->save();

        $actor = ActorReference::of($agent);

        if ($agent->default_inbox_id === null) {
            $provision = new ProvisionActorInboxCommand($actor, $agent->name);
            $this->app->make(JournalCommandDispatcher::class)->run('provision actor inbox', $provision);
            $agent->refresh();
        }

        $session = AgentSession::query()->find(TestId::of(10))
            ?? new AgentSession()->forceFill([
                'driver_key' => 'claude',
                'account_id' => TestId::of(20),
                'model' => 'haiku',
                'effort' => 'low',
                'profile_key' => null,
                'profile_revision' => null,
            ]);
        $session->id = TestId::of(10);
        $session->agent_id = $agent->id;
        $session->save();

        return new StackTarget($agent->id, $session->id);
    }

    /**
     * The rewriting state, which runs another line in place of each line it knows.
     */
    protected function rewriting(): RewriteState
    {
        return new RewriteState([
            'composer test' => 'git status',
            'make docs' => 'acme publish --docs',
        ]);
    }

    protected function tearDownCommittedHookStack(): void
    {
        $this->emptyTables(...self::committedTables());
    }

    /**
     * What the started agent's program is told when it asks to stop, answered through the journal.
     */
    protected function replyStop(): string
    {
        $reply = $this->journal->replyHook($this->target, $this->stop(), $this->capabilities());

        return DriverReplyShape::stop($reply, $this->app->make(AgentTextRenderer::class))->stdout;
    }

    protected function callAs(string $callId, string|null $inputDigest = null): void
    {
        $this->app->instance(
            AgentContext::class,
            new AgentContext(
                TestId::of(1),
                TestId::of(10),
                new SignedCall($callId, CarbonImmutable::now(), $inputDigest ?? self::inputDigest()),
                null,
                TransportProfileType::Mcp,
            ),
        );
        $this->app->make(CurrentActorSetter::class)->set(
            ActorReference::forAgent(TestId::of(1)),
            TestStartAuthority::forAgent(TestId::of(1)),
        );
    }

    protected function task(int $number): InMemoryTaskState
    {
        return new InMemoryTaskState($number, 1, $this->tasks);
    }

    protected function machine(): AgentStateMachine
    {
        return $this->app->make(AgentStateMachine::class);
    }

    protected function capabilities(RewriteSupport $rewrites = RewriteSupport::WithoutApproval): DriverCapability
    {
        return new DriverCapability(
            'Test driver',
            'pre-tool, post-tool and stop replies',
            ['onShellCommandRequested', 'onToolFinished', 'onStopRequested'],
            $rewrites,
        );
    }

    protected function stop(): StopRequested
    {
        return new StopRequested($this->hookIdentity(), new StopDetail('turn-1', false, ''));
    }

    protected function shell(string $line): ShellCommandRequested
    {
        $hook = $this->hookIdentity();
        $command = new ListedCommandParser()->parse($line, ShellDialect::Bash);

        return new ShellCommandRequested(
            $hook,
            $command,
            '/',
        );
    }

    /**
     * @return list<string>
     */
    protected function storedTypeKeys(): array
    {
        return array_map(
            fn (FrameRecord $frame) => $frame->typeKey,
            AgentStackRecord::query()->forTarget($this->target)->sole()->frames->all(),
        );
    }

    protected static function inputDigest(string $input = 'the input'): string
    {
        return hash('sha256', $input);
    }

    /**
     * @return list<string>
     */
    private static function committedTables(): array
    {
        return [
            'agent_stacks',
            'hook_calls',
            'links',
            'tasks',
            'messages',
            'sequence_runs',
            'memories',
            'rules',
            'users',
            'agents',
            'agent_sessions',
            'session_policies',
            'session_tokens',
            'process_runs',
            'segment_runs',
            'shell_requests',
            'pending_agent_messages',
        ];
    }

    private function hookIdentity(): HookIdentity
    {
        return TestActorFactory::hookIdentity(1, 10, 'call-1', self::inputDigest());
    }
}
