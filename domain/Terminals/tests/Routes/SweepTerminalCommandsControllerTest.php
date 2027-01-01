<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Drivers\Claude\HookProtocol;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Drivers\HookResponse;
use App\Engine\Health\Commands\RecordHealth\RecordHealthCommand;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Models\HealthAlert;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Lines\Data\WrappedSegmentData;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Engine\Storage\Gauges\DiskSpaceGauge;
use App\Engine\Storage\StorageLimit;
use Carbon\CarbonInterface;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Enums\WaiterHeader;
use Domain\Terminals\Events\TerminalNewsReported;
use Domain\Terminals\Http\Controllers\SweepTerminalCommandsController;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\MachineCacheStorage;
use Domain\Terminals\Support\MachineSizeCache;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Illuminate\Support\Str;
use Mockery;
use Override;
use Psr\Log\LoggerInterface;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\MovesCommandsToBackground;

#[TestSubject(SweepTerminalCommandsController::class)]
final class SweepTerminalCommandsControllerTest extends EngineTestCase
{
    use CountsDatabaseQueries;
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
     * The processes of the chat whose starts its waiter took, which it names with each report.
     *
     * @var list<string>
     */
    private array $takenIds = [];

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

        $this->recordShellHook($this->runId, 'PostToolUse', [
            ...$call,
            'tool_response' => '',
        ], $line);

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

    public function test_after_a_restart_only_what_the_machine_names_and_what_started_since_goes_on(): void
    {
        $run = $this->startedChat('restart-token');
        [$dead, $live] = $this->processesOf($run, ['dead', 'live']);

        $this->travel(5)->minutes();

        $startedAt = now()->getTimestamp();

        config()->set('journal.started_at', $startedAt);

        [$later] = $this->processesOf($run, ['later']);

        $this->travel(2)->hours();

        $this->reportRestart($run, $startedAt, [$live]);

        $stopped = Process::query()->findOrFail($dead);

        $this->assertSame(ProcessStatus::Stopped, $stopped->status);
        $this->assertSame(StopReason::EndedWhileAway, $stopped->stop_reason->get());
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($live)->status);
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($later)->status);
    }

    public function test_a_machine_that_says_nothing_or_names_no_chat_closes_nothing(): void
    {
        $run = $this->startedChat('restart-token');
        [$process] = $this->processesOf($run, ['quiet']);

        $this->travel(5)->minutes();

        config()->set('journal.started_at', now()->getTimestamp());

        $this->withToken('restart-token')->post(route('terminals.commands'), ['running' => ''])->assertOk();

        $this->withToken('restart-token')->post(route('terminals.commands'), [
            'restarted' => now()->getTimestamp(),
            'folders' => (string) Str::ulid(),
        ])->assertOk();

        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($process)->status);
    }

    public function test_a_start_that_has_not_reached_the_machine_is_not_closed(): void
    {
        $run = $this->startedChat('restart-token');
        [$waiting] = $this->processesOf($run, ['waiting'], isTaken: false);

        $this->travel(5)->minutes();

        config()->set('journal.started_at', now()->getTimestamp());

        $this->reportRestart($run, now()->getTimestamp(), []);

        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($waiting)->status);
    }

    public function test_the_report_of_fifty_live_processes_asks_as_often_as_that_of_one(): void
    {
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 100));

        $run = $this->startedChat('restart-token');

        $this->dispatch(new UpdateSettingCommand(ProcessQueue::WAITS_FOR_MEMORY, false));
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::WAITS_FOR_PROCESSOR, false));

        $names = array_map(static fn (int $number): string => "process {$number}", range(1, 50));
        $first = $this->processesOf($run, ['one']);
        $startedAt = now()->addHour()->getTimestamp();

        config()->set('journal.started_at', $startedAt);

        $report = fn (array $ids): array => $this->queriesOn(
            'processes',
            fn () => $this->reportRestart($run, $startedAt, $ids),
        );

        $withOne = count($report($first));

        $all = [...$first, ...$this->processesOf($run, array_slice($names, 1))];

        $this->assertCount($withOne, $report($all));
        $this->assertSame(50, Process::query()->where('status', ProcessStatus::Running)->count());
    }

    public function test_a_command_the_driver_moved_ends_only_when_none_of_its_running_parts_is_named(): void
    {
        $run = $this->startedChat('restart-token');
        $unnamed = $this->moveCommandToBackground($run->id, 'gone', 'call-gone');
        $named = $this->moveCommandToBackground($run->id, 'kept', 'call-kept');
        $unseen = $this->moveCommandToBackground($run->id, 'unseen', 'call-unseen');

        $this->startedPartOf($unnamed);

        $part = $this->startedPartOf($named);

        $this->travel(5)->minutes();

        config()->set('journal.started_at', now()->getTimestamp());

        $this->reportRestart($run, now()->getTimestamp(), [$part]);

        $this->assertSame(ProcessStatus::Stopped, Process::query()->findOrFail($unnamed->id)->status);
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($named->id)->status);
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($unseen->id)->status);
    }

    /**
     * Starts processes of the chat's agent, whose starts its waiter takes unless told otherwise, and gives their ids.
     *
     * @param  DriverRunContract  $run
     * @param  list<string>  $names
     * @param  bool  $isTaken
     * @return list<string>
     */
    private function processesOf(DriverRunContract $run, array $names, bool $isTaken = true): array
    {
        $this->domain(CurrentRun::class)->enter(DriverRun::query()->findOrFail($run->id)->asResource());

        $ids = $this->asActor($run->actorId, fn (): array => array_map(
            fn (string $name): string => $this->dispatch(
                new CreateBackgroundProcessCommand(CreateBackgroundProcessData::new($name, 'sleep 60')),
            )->id,
            $names,
        ));

        if ($isTaken) {
            $this->takenIds = [...$this->takenIds, ...$ids];

            $live = 'ids='.implode(',', $this->takenIds);

            $this->withToken('restart-token')->withHeader(WaiterHeader::LiveProcesses->value, $live)
                ->post(route('terminals.processes'));

            $this->flushHeaders();
        }

        return $ids;
    }

    /**
     * Records the only part of the command and its start, and gives its id.
     */
    private function startedPartOf(Process $process): string
    {
        $segmentId = (string) Str::ulid();

        $segments = [WrappedSegmentData::from([
            'id' => $segmentId,
            'text' => $process->command,
        ])];

        $data = RecordShellSegmentSignalData::new(ShellSegmentSignal::Started, now()->getTimestamp(), 0);

        $this->dispatch(new RecordShellSegmentsCommand($process->actor_id, $process->tool_call_id, $segments));
        $this->dispatch(new RecordShellSegmentSignalCommand($segmentId, $data));

        return $segmentId;
    }

    /**
     * Sends what the machine of the chat says once after the journal started.
     *
     * @param  DriverRunContract  $run
     * @param  int  $startedAt
     * @param  list<string>  $aliveIds
     */
    private function reportRestart(DriverRunContract $run, int $startedAt, array $aliveIds): void
    {
        $this->withToken('restart-token')->post(route('terminals.commands'), [
            'restarted' => $startedAt,
            'folders' => $run->id,
            'alive' => implode(',', $aliveIds),
        ])->assertOk();
    }

    public function test_a_machine_disk_that_is_nearly_full_reaches_health_until_it_has_room_again(): void
    {
        $this->reportDisk(freeGigabytes: 2);
        $this->dispatch(new RecordHealthCommand([...$this->app->make(DiskSpaceGauge::class)->read()]));

        $this->assertTrue(HealthAlert::isOpen(HealthMeasure::DiskSpace));

        $this->reportDisk(freeGigabytes: 200);
        $this->dispatch(new RecordHealthCommand([...$this->app->make(DiskSpaceGauge::class)->read()]));

        $this->assertFalse(HealthAlert::isOpen(HealthMeasure::DiskSpace));
    }

    private function reportDisk(int $freeGigabytes): void
    {
        $fields = [
            'diskTotalKilobytes' => 500 * 1048576,
            'diskFreeKilobytes' => $freeGigabytes * 1048576,
        ];

        $this->withToken(self::TOKEN)->post(route('terminals.commands'), $fields)->assertOk();
    }

    public function test_what_a_terminal_ended_stands_in_the_system_log_with_its_age_and_its_agent(): void
    {
        $command = $this->segmentOf((string) Str::ulid(), startedAt: now()->subMinutes(90));
        $log = Mockery::spy(LoggerInterface::class);

        $this->app->instance(LoggerInterface::class, $log);

        $this->withToken(self::TOKEN)->post(route('terminals.commands'), ['swept' => $command])->assertOk();

        $log->shouldHaveReceived('warning')->once()->with(
            Mockery::on(static fn (string $message): bool => str_contains($message, ' 90 minutes ')),
            [
                'command' => 'node sizes.cjs',
                'id' => $command,
            ],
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

        $fields = [
            'run' => $this->runId,
            'stopped' => 'x-test-php,x-test-postgres,$(no name)',
            'removed' => '',
        ];

        $this->withToken(self::TOKEN)->post(route('terminals.commands'), $fields)->assertOk();

        $log->shouldHaveReceived('warning')->once()->with(
            Mockery::type('string'),
            [
                'stopped' => ['x-test-php', 'x-test-postgres'],
                'removed' => [],
                'run' => $this->runId,
            ],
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

        foreach ([
            '/home/ada/shop' => '2048',
            '/home/ada/site' => '1',
        ] as $project => $size) {
            $this->withToken(self::TOKEN)
                ->post(route('terminals.commands'), [
                    'chatProject' => $project,
                    'chatKilobytes' => $size,
                ])
                ->assertOk();
        }

        $sizes = $this->app->make(MachineSizeCache::class)->allOf(HealthMeasure::ChatFolders);

        $this->assertSame([
            '/home/ada/shop' => 2048 * 1024,
            '/home/ada/site' => 1024,
        ], $sizes);
    }

    public function test_machine_caches_are_measured_and_their_excess_is_cleared_on_the_reporting_machine(): void
    {
        $this->startedParent();
        $this->dispatch(new UpdateSettingCommand(StorageLimit::SETTING, 1));

        $this->withToken(self::TOKEN)->post(route('terminals.commands'), [
            'cleanCopiesKilobytes' => 2097152,
            'cleanCopiesClearableKilobytes' => 1048576,
            'previousVersionsKilobytes' => 262144,
            'previousVersionsClearableKilobytes' => 262144,
        ])->assertOk()
            ->assertJsonPath('cacheToClear.clean-copies', 262144)
            ->assertJsonPath('cacheToClear.previous-versions', 0);

        $shares = $this->app->make(MachineCacheStorage::class)->storageShares();

        $this->assertSame([2 * StorageLimit::GIGABYTE, 268435456], array_column($shares, 'bytes'));
        $this->assertSame([false, false], array_column($shares, 'isOnServer'));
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
            ->assertJson([
                'ended' => [$branch],
                'idle' => [],
                'idleTests' => [],
            ]);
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

    #[WritesRecords('a chat with each window, parent and report, as the ways of starting one leave them')]
    public function test_the_report_of_a_resting_run_decides_which_containers_rest_and_nothing_else_does(): void
    {
        [$parent, $child] = $this->parentAndChild();

        $this->travel(6)->minutes();

        $cases = [[true, true, true], [true, false, false], [false, true, false], [false, false, true]];

        foreach ($cases as [$ends, $window, $parented]) {
            TerminalChat::query()->whereKey($child->id)->update([
                'ends_with_report' => $ends,
                'has_terminal_window' => $window,
                'parent_actor_id' => $parented ? $parent->agent_actor_id : null,
            ]);

            $run = [$child->driver_run_id];

            $this->assertSame($ends ? [$run, []] : [[], $run], $this->idleAmong($child));
        }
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

        $fields = [
            'run' => $parent->driver_run_id,
            'stopped' => 'x-test-php,x-test-postgres',
        ];

        $words = [
            'containers' => 'x-test-php x-test-postgres',
            'minutes' => 5,
        ];

        $this->recordEvents();
        $this->withToken(self::TOKEN)->post(route('terminals.commands'), $fields)->assertOk();

        $this->assertNoticeHeld($parent, __('terminals.containers.stopped', $words));
    }

    public function test_what_a_command_left_in_a_container_stands_in_the_system_log_with_its_name(): void
    {
        $log = Mockery::spy(LoggerInterface::class);

        $this->app->instance(LoggerInterface::class, $log);

        $fields = [
            'sweptRun' => $this->runId,
            'left' => 'x-test-php|107:php router.php',
        ];

        $this->withToken(self::TOKEN)->post(route('terminals.commands'), $fields)->assertOk();

        $this->withToken(self::TOKEN)->post(route('terminals.commands'), [
            ...$fields,
            'left' => '$(id)',
        ])->assertOk();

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
        $this->assertNotRaised(TerminalNewsReported::class);

        $this->travel(31)->minutes();
        $this->withToken(self::TOKEN)->post(route('terminals.commands'), $fields)->assertOk();
        $this->travel(5)->minutes();
        $this->withToken(self::TOKEN)->post(route('terminals.commands'), $fields)->assertOk();

        $words = [
            'project' => 'second-journal',
            'agent' => $this->app->make(ActorNameReader::class)->nameOf($child->agent_actor_id),
            'minutes' => 30,
        ];

        $this->assertRaisedTimes(TerminalNewsReported::class, 2);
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
     * @param  TerminalChat  ...$chats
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
            TerminalNewsReported::class,
            static fn (TerminalNewsReported $held): bool => [$held->actorId, $held->line] === [
                $chat->agent_actor_id,
                $text,
            ],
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

        $segment = WrappedSegmentData::from([
            'id' => $commandId,
            'text' => 'node sizes.cjs',
        ]);

        $this->app->make(ShellSegmentCache::class)
            ->register($this->actor()->actorId(), $callId, [$segment], $isOfNative);

        return $commandId;
    }

    /**
     * Those of the commands the terminal has to end.
     *
     * @param  string  ...$commandIds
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
