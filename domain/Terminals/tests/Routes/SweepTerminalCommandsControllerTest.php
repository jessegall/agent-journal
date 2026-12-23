<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Drivers\Claude\HookProtocol;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use Carbon\CarbonInterface;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Http\Controllers\SweepTerminalCommandsController;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\DispatchesLocalSubagents;
use Illuminate\Support\Str;
use Mockery;
use Override;
use Psr\Log\LoggerInterface;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;
use Tests\Support\MovesCommandsToBackground;

#[Tests(SweepTerminalCommandsController::class)]
final class SweepTerminalCommandsControllerTest extends EngineTestCase
{
    use DispatchesLocalSubagents;
    use MovesCommandsToBackground;
    use SeedsAccounts;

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

    public function test_a_command_of_a_native_subagent_is_over_once_the_subagent_stopped(): void
    {
        $command = $this->segmentOf($this->requestShellOfSubagent($this->runId, 'bun sheet.ts'), isOfSubagent: true);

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
        $command = $this->segmentOf($this->requestShellOfSubagent($this->runId), isOfSubagent: true);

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

    public function test_a_copy_is_no_longer_needed_once_its_subagent_was_deleted(): void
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
            ->assertExactJson(['ended' => [$branch]]);
    }

    public function test_a_terminal_without_an_open_run_is_refused(): void
    {
        $this->withToken('another')->post(route('terminals.commands'))->assertUnauthorized();
    }

    /**
     * Keeps a command as a part of the line of the tool call, and gives its id.
     */
    private function segmentOf(
        string $callId,
        bool $isOfSubagent = false,
        CarbonInterface|null $startedAt = null,
    ): string {
        $commandId = (string) Str::ulid($startedAt);
        $segment = WrappedSegmentData::from(['id' => $commandId, 'text' => 'node sizes.cjs']);

        $this->app->make(ShellSegmentCache::class)
            ->register($this->actor()->actorId(), $callId, [$segment], $isOfSubagent);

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
