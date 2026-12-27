<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Drivers\Claude\HookProtocol;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Drivers\HookResponse;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Lines\Data\WrappedSegmentData;
use App\Engine\Shell\Segments\ShellSegmentCache;
use Carbon\CarbonInterface;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Http\Controllers\SweepTerminalCommandsController;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\MachineSizeCache;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Illuminate\Support\Str;
use Mockery;
use Override;
use Psr\Log\LoggerInterface;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\MovesCommandsToBackground;

#[TestSubject(SweepTerminalCommandsController::class)]
final class SweepTerminalCommandsControllerTest extends EngineTestCase
{
    use DispatchesLocalAgents;
    use MovesCommandsToBackground;
    use SeedsAccounts;
    use StartsBackgroundProcesses;

    /**
     * The token of the terminal that asks.
     */
    private const string TOKEN = 'a-token-the-waiter-beside-the-driver-has';

    /**
     * The run of the agent whose commands the tests start.
     */
    private string $runId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->dispatch(
            new CreateDriverRunCommand(
                $this->agentActor()->actorId(),
                'chat',
                DriverRun::hashOf(self::TOKEN),
                driver: TerminalDriver::class,
                workingFolder: None::create(),
            ),
        );

        $this->runId = $this->workInRun($this->actor(), 'x')->id;
    }

    public function test_a_command_left_in_the_background_is_over_a_minute_after_its_tool_call(): void
    {
        $line = '( node sizes.cjs & )';
        $call = ['tool_use_id' => 'left'];
        $command = $this->segmentOf($this->recordShellHook($this->runId, 'PreToolUse', $call, $line));

        $this->travel(5)->minutes();
        $this->assertSame([], $this->endedAmong($command));

        $this->recordShellHook($this->runId, 'PostToolUse', [...$call, 'tool_response' => ''], $line);
        $this->assertSame([], $this->endedAmong($command));

        $this->travel(2)->minutes();
        $this->assertSame([$command], $this->endedAmong($command));
    }

    public function test_a_command_of_a_native_agent_is_over_once_the_child_stopped(): void
    {
        $command = $this->segmentOf($this->requestShellOfNative($this->runId, 'bun sheet.ts'), isOfNative: true);

        $this->travel(5)->minutes();
        $this->assertSame([], $this->endedAmong($command));

        $stop = new HookProtocol()->callOf([
            'hook_event_name' => 'SubagentStop',
            'session_id' => 'one',
            'agent_id' => 'a63b',
        ]);

        $this->dispatch(new RecordHookCallCommand(
            $this->runId,
            $stop->withHookId((string) Str::ulid()),
            HookResponse::neutral(),
        ));

        $this->travel(2)->minutes();
        $this->assertSame([$command], $this->endedAmong($command));
    }

    public function test_a_command_is_over_once_the_run_of_its_agent_ended(): void
    {
        $command = $this->segmentOf($this->requestShellOfNative($this->runId), isOfNative: true);

        $this->dispatch(new EndDriverRunCommand($this->runId));
        $this->travel(2)->minutes();

        $this->assertSame([$command], $this->endedAmong($command));
    }

    public function test_a_command_whose_tool_call_the_journal_no_longer_keeps_is_over(): void
    {
        $old = $this->segmentOf((string) Str::ulid(), startedAt: now()->subHour());
        $new = $this->segmentOf((string) Str::ulid());

        $this->assertSame([$old], $this->endedAmong($old, $new));
    }

    public function test_what_goes_on_in_the_background_and_what_the_journal_does_not_know_is_never_over(): void
    {
        $moved = $this->segmentOf($this->moveCommandToBackground($this->runId)->tool_call_id);
        $starter = (string) Str::ulid(now()->subHour());
        $unknown = (string) Str::ulid(now()->subHour());

        $this->app->make(ShellSegmentCache::class)
            ->registerProcess($this->actor()->actorId(), $starter, 'start the subagents', 'its-key');

        $this->travel(2)->hours();

        $this->assertSame([], $this->endedAmong($moved, $starter, $unknown, 'no id'));
    }

    public function test_what_a_terminal_ended_stands_in_the_system_log_with_its_age_and_its_agent(): void
    {
        $command = $this->segmentOf((string) Str::ulid(), startedAt: now()->subMinutes(90));
        $log = Mockery::spy(LoggerInterface::class);

        $this->app->instance(LoggerInterface::class, $log);

        $this->withToken(self::TOKEN)->post(route('terminals.commands'), ['swept' => $command])->assertOk();

        $log->shouldHaveReceived('warning')->once()->with(
            Mockery::on(static fn (string $message): bool => str_contains($message, ' 90 minutes ')),
            ['command' => 'node sizes.cjs', 'id' => $command],
        );
    }

    public function test_what_runs_without_an_owner_stands_in_the_system_log_once_a_day(): void
    {
        $unknown = (string) Str::ulid(now()->subHours(3));
        $log = Mockery::spy(LoggerInterface::class);

        $this->app->instance(LoggerInterface::class, $log);

        $this->endedAmong($unknown, $this->segmentOf((string) Str::ulid()), (string) Str::ulid());
        $this->endedAmong($unknown);

        $log->shouldHaveReceived('warning')->once()->with(
            Mockery::on(static fn (string $message): bool => str_contains($message, ' 3 hours ')),
            ['id' => $unknown],
        );
    }

    public function test_the_containers_a_terminal_cleared_stand_in_the_system_log(): void
    {
        $log = Mockery::spy(LoggerInterface::class);

        $this->app->instance(LoggerInterface::class, $log);

        $fields = ['run' => $this->runId, 'stopped' => 'x-test-php,x-test-postgres,$(no name)', 'removed' => ''];

        $this->withToken(self::TOKEN)->post(route('terminals.commands'), $fields)->assertOk();

        $log->shouldHaveReceived('warning')->once()->with(
            Mockery::type('string'),
            ['stopped' => ['x-test-php', 'x-test-postgres'], 'removed' => [], 'run' => $this->runId],
        );
    }

    public function test_a_copy_a_user_started_a_chat_in_that_a_machine_removed_stands_in_the_system_log(): void
    {
        $log = Mockery::spy(LoggerInterface::class);

        $this->app->instance(LoggerInterface::class, $log);

        foreach (['20261221-101500/my project', '../project', '20261221-101500/a/b'] as $folder) {
            $this->withToken(self::TOKEN)
                ->post(route('terminals.commands'), ['removedFolder' => $folder])
                ->assertOk();
        }

        $log->shouldHaveReceived('info')->once()
            ->with(Mockery::type('string'), ['folder' => '20261221-101500/my project']);
    }

    public function test_what_the_temporary_files_take_is_kept_for_the_user_of_the_machine(): void
    {
        $this->startedParent();

        foreach (['2048', 'many'] as $size) {
            $this->withToken(self::TOKEN)
                ->post(route('terminals.commands'), ['temporaryKilobytes' => $size])
                ->assertOk();

            $sizes = $this->app->make(MachineSizeCache::class)->allOf(HealthMeasure::TemporaryFiles);

            $this->assertSame([(int) $size * 1024], array_values($sizes));
        }
    }

    public function test_what_the_folders_of_chats_take_is_kept_for_each_project_of_a_machine(): void
    {
        $this->startedParent();

        foreach (['/home/ada/shop' => '2048', '/home/ada/site' => '1'] as $project => $size) {
            $this->withToken(self::TOKEN)
                ->post(route('terminals.commands'), ['chatProject' => $project, 'chatKilobytes' => $size])
                ->assertOk();
        }

        $sizes = $this->app->make(MachineSizeCache::class)->allOf(HealthMeasure::ChatFolders);

        $this->assertSame(['/home/ada/shop' => 2048 * 1024, '/home/ada/site' => 1024], $sizes);
    }

    public function test_a_copy_is_no_longer_needed_once_its_child_was_deleted(): void
    {
        $parent = $this->startedParent();

        $this->dispatchedBy($parent, ['read', 'write']);

        $chat = TerminalChat::query()->latest('id')->firstOrFail();
        $branch = $chat->copy_branch->get();
        $agent = Agent::query()->forActorId($chat->agent_actor_id)->sole();

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
        $this->dispatch(new DeleteAgentCommand($agent->id, DeleteAgentData::new()));
        $this->travel(6)->minutes();

        $this->withToken(self::TOKEN)
            ->post(route('terminals.commands'), ['copies' => "{$branch},journal/another-abc123,no branch"])
            ->assertOk()
            ->assertJson(['ended' => [$branch], 'idle' => [], 'idleTests' => []]);
    }

    public function test_an_agent_that_rests_needs_no_test_container_and_a_child_none_at_all(): void
    {
        [$parent, $child] = $this->parentAndChild();

        $this->assertSame([[], []], $this->idleAmong($parent, $child));

        $this->travel(6)->minutes();
        $this->assertSame(
            [[$child->driver_run_id], [$parent->driver_run_id]],
            $this->idleAmong($parent, $child),
        );
    }

    #[WritesRecords('a terminal that is open again, which only its program on a machine says')]
    public function test_an_agent_whose_child_or_process_runs_needs_its_containers(): void
    {
        [$parent, $child] = $this->parentAndChild();

        $this->travel(6)->minutes();
        $this->backgroundProcessOf($child->agentActor, $child->inbox_id, 'server', 'php artisan serve');

        // Its terminal is still open, as the process would have ended with it.
        TerminalChat::query()->whereKey($child->id)->update(['is_connected' => true]);

        $this->assertSame([[], []], $this->idleAmong($parent, $child));
    }

    public function test_an_agent_gets_a_notice_of_the_containers_that_were_stopped(): void
    {
        $parent = $this->startedParent();
        $fields = ['run' => $parent->driver_run_id, 'stopped' => 'x-test-php,x-test-postgres'];
        $words = ['containers' => 'x-test-php x-test-postgres', 'minutes' => 5];

        $this->recordEvents();
        $this->withToken(self::TOKEN)->post(route('terminals.commands'), $fields)->assertOk();

        $this->assertNoticeHeld($parent, __('terminals.containers.stopped', $words));
    }

    public function test_what_a_command_left_in_a_container_stands_in_the_system_log_with_its_name(): void
    {
        $log = Mockery::spy(LoggerInterface::class);

        $this->app->instance(LoggerInterface::class, $log);

        $fields = ['sweptRun' => $this->runId, 'left' => 'x-test-php|107:php router.php'];

        $this->withToken(self::TOKEN)->post(route('terminals.commands'), $fields)->assertOk();
        $this->withToken(self::TOKEN)->post(route('terminals.commands'), [...$fields, 'left' => '$(id)'])->assertOk();

        $log->shouldHaveReceived('warning')->once()->with(Mockery::type('string'), [
            'command' => 'php router.php',
            'container' => 'x-test-php',
            'minutes' => 107,
            'actor' => DriverRun::query()->findOrFail($this->runId)->actor_id,
        ]);
    }

    public function test_an_agent_and_its_parent_get_a_notice_of_a_compose_project_nobody_uses_once_a_day(): void
    {
        [$parent, $child] = $this->parentAndChild();
        $branch = $child->copy_branch->get();
        $fields = ['projects' => "{$branch}:second-journal,journal/unknown-abc123:shop,no project"];

        $this->recordEvents();
        $this->withToken(self::TOKEN)->post(route('terminals.commands'), $fields)->assertOk();
        $this->assertNotRaised(AgentNoticeHeld::class);

        $this->travel(31)->minutes();
        $this->withToken(self::TOKEN)->post(route('terminals.commands'), $fields)->assertOk();
        $this->travel(5)->minutes();
        $this->withToken(self::TOKEN)->post(route('terminals.commands'), $fields)->assertOk();

        $words = [
            'project' => 'second-journal',
            'agent' => $this->app->make(ActorNameReader::class)->nameOf($child->agent_actor_id),
            'minutes' => 30,
        ];

        $this->assertRaisedTimes(AgentNoticeHeld::class, 2);
        $this->assertNoticeHeld($child, __('terminals.containers.project_unused', $words));
        $this->assertNoticeHeld($parent, __('terminals.containers.started_agent_project_unused', $words));
    }

    public function test_a_terminal_without_an_open_run_is_refused(): void
    {
        $this->withToken('another')->post(route('terminals.commands'))->assertUnauthorized();
    }

    /**
     * An agent that works in a terminal, and a child agent of it with a copy of the project.
     *
     * @return array{TerminalChat, TerminalChat}
     */
    private function parentAndChild(): array
    {
        $parent = $this->startedParent();

        $this->dispatchedBy($parent, ['read', 'write']);

        return [$parent, TerminalChat::query()->whereKeyNot($parent->id)->sole()];
    }

    /**
     * The runs of the chats whose containers are not needed now, and those of which only the test containers are not.
     *
     * @return array{list<string>, list<string>}
     */
    private function idleAmong(TerminalChat ...$chats): array
    {
        $runIds = array_map(static fn (TerminalChat $chat): string => $chat->driver_run_id, $chats);

        $answer = $this->withToken(self::TOKEN)
            ->post(route('terminals.commands'), ['runs' => implode(',', $runIds)])
            ->assertOk();

        return [$answer->json('idle'), $answer->json('idleTests')];
    }

    /**
     * Asserts that the text waits for the next turn of the agent of the chat.
     */
    private function assertNoticeHeld(TerminalChat $chat, string $text): void
    {
        $this->assertRaised(
            AgentNoticeHeld::class,
            static fn (AgentNoticeHeld $held): bool => [$held->actorId, $held->text] === [$chat->agent_actor_id, $text],
        );
    }

    /**
     * Keeps a command as a part of the line of the tool call, and gives its id.
     */
    private function segmentOf(
        string $callId,
        bool $isOfNative = false,
        CarbonInterface|null $startedAt = null,
    ): string {
        $commandId = (string) Str::ulid($startedAt);
        $segment = WrappedSegmentData::from(['id' => $commandId, 'text' => 'node sizes.cjs']);

        $this->app->make(ShellSegmentCache::class)
            ->register($this->actor()->actorId(), $callId, [$segment], $isOfNative);

        return $commandId;
    }

    /**
     * Those of the commands the terminal has to end.
     *
     * @return list<string>
     */
    private function endedAmong(string ...$commandIds): array
    {
        return $this->withToken(self::TOKEN)
            ->post(route('terminals.commands'), ['running' => implode(',', $commandIds)])
            ->assertOk()
            ->json('ended');
    }
}
