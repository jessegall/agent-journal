<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Contracts\TerminalProcessQueue;
use App\Drivers\DriverWorkSignals;
use App\Drivers\TerminalProcessLauncher;
use App\Engine\Drivers\Enums\DeliveryMethod;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Machine\MachineShares;
use App\Engine\Machine\ReportedMemoryCache;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ProcessorUse;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessorTimeCache;
use App\Engine\Shell\ProcessQueue;
use App\Engine\Shell\ProcessStartOptions;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Terminals\Http\Controllers\TakeTerminalProcessWorkController;
use Domain\Terminals\Http\Controllers\WakeTerminalDriverController;
use Domain\Terminals\Support\LostProcesses;
use Domain\Terminals\Support\MachineMemoryRecorder;
use Domain\Terminals\Support\ProcessorTimeRecorder;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Override;
use Tests\Support\Attributes\Tests;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\MovesCommandsToBackground;

#[Tests(WakeTerminalDriverController::class)]
final class WakeTerminalDriverControllerTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use MovesCommandsToBackground;
    use SeedsAccounts;
    use StartsTerminalChats;

    private const string TOKEN = 'a-token-the-waiter-beside-the-driver-has';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Sleep::fake();
        $this->beforeApplicationDestroyed(static fn () => Sleep::fake(false));
    }

    public function test_the_waiter_gets_the_wake_line_once_work_waits_and_nothing_before(): void
    {
        $actorId = $this->agentActor()->actorId();

        $this->dispatch(
            new CreateDriverRunCommand(
                $actorId,
                'chat',
                DriverRun::hashOf(self::TOKEN),
                driver: TerminalDriver::class,
                workingFolder: None::create(),
            ),
        );

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))->assertNoContent();
        Sleep::assertSleptTimes(25);

        $data = HoldAgentNoticeData::new('message:7', 'Message 7 waits for you.');

        $this->dispatch(new HoldAgentNoticeCommand($actorId, $data));

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))
            ->assertOk()
            ->assertContent(JournalPrompt::of(__('agents.prompts.message_waiting')));

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))->assertNoContent();
    }

    public function test_the_waiting_line_of_a_terminal_chat_comes_with_the_way_its_owner_chose(): void
    {
        $run = $this->startedChat(self::TOKEN);

        $data = HoldAgentNoticeData::new('message:7', 'Message 7 waits for you.');

        $this->dispatch(new HoldAgentNoticeCommand($run->actorId, $data));

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))
            ->assertOk()
            ->assertHeader(WakeTerminalDriverController::DELIVERY_METHOD_HEADER, DeliveryMethod::Queue->value);
    }

    public function test_a_driver_at_work_is_not_woken_until_its_turn_ended_or_fell_silent(): void
    {
        $run = $this->startedChat(self::TOKEN);

        $this->report($run->id, 'UserPromptSubmit', ['prompt' => 'Go on.']);
        $this->dispatch(
            new HoldAgentNoticeCommand(
                $run->actorId,
                HoldAgentNoticeData::new('message:7', 'Message 7 waits for you.'),
            ),
        );

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))
            ->assertNoContent()
            ->assertHeader(TakeTerminalProcessWorkController::POLL_HEADER, 'yes');
        Sleep::assertNeverSlept();

        $this->withToken(self::TOKEN)->post(route('terminals.processes'))
            ->assertNoContent()
            ->assertHeader(TakeTerminalProcessWorkController::POLL_HEADER, 'yes');

        $this->travel(4)->minutes();
        $this->withToken(self::TOKEN)->post(route('terminals.wake'))->assertOk();
    }

    public function test_a_driver_that_stopped_is_woken_at_once_for_what_came_while_it_stopped(): void
    {
        $run = $this->startedChat(self::TOKEN);

        $this->report($run->id, 'UserPromptSubmit', ['prompt' => 'Go on.']);
        $this->report($run->id, 'Stop', []);
        $this->dispatch(
            new HoldAgentNoticeCommand(
                $run->actorId,
                HoldAgentNoticeData::new('message:7', 'Message 7 waits for you.'),
            ),
        );

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))->assertOk();
    }

    public function test_a_stopped_turn_notifies_the_waiter_to_interrupt_the_driver_once(): void
    {
        $actorId = $this->agentActor()->actorId();

        $run = $this->dispatch(
            new CreateDriverRunCommand(
                $actorId,
                'chat',
                DriverRun::hashOf(self::TOKEN),
                driver: TerminalDriver::class,
                workingFolder: None::create(),
                type: DriverRunType::Terminal,
            ),
        );

        $this->dispatch(new StopDriverRunCommand($run->id));

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))
            ->assertOk()
            ->assertHeader(
                WakeTerminalDriverController::DELIVERY_METHOD_HEADER,
                WakeTerminalDriverController::INTERRUPT_WAY,
            );

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))->assertNoContent();
    }

    public function test_a_waiter_that_asks_for_process_work_gets_the_interrupt_of_a_busy_turn_once(): void
    {
        $run = $this->startedChat(self::TOKEN);

        $this->report($run->id, 'UserPromptSubmit', ['prompt' => 'Go on.']);
        $this->dispatch(new StopDriverRunCommand($run->id));

        $way = WakeTerminalDriverController::DELIVERY_METHOD_HEADER;

        $this->withToken(self::TOKEN)->post(route('terminals.processes'))->assertHeaderMissing($way);

        $this->withHeader(TakeTerminalProcessWorkController::INTERRUPTS_HEADER, 'yes');

        $this->withToken(self::TOKEN)->post(route('terminals.processes'))
            ->assertHeader($way, WakeTerminalDriverController::INTERRUPT_WAY);
        $this->withToken(self::TOKEN)->post(route('terminals.processes'))->assertHeaderMissing($way);
    }

    public function test_a_running_process_the_waiter_no_longer_has_is_ended_and_live_or_new_ones_stay(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $this->domain(CurrentRun::class)->enter(DriverRun::query()->findOrFail($run->id)->asResource());
        [$lost, $live] = $this->asActor($run->actorId, fn (): array => [
            $this->dispatch(new CreateBackgroundProcessCommand(CreateBackgroundProcessData::new('lost', 'sleep 60'))),
            $this->dispatch(new CreateBackgroundProcessCommand(CreateBackgroundProcessData::new('live', 'sleep 60'))),
        ]);

        $this->withToken(self::TOKEN)->withHeader(LostProcesses::LIVE_HEADER, "ids={$lost->id},{$live->id}")
            ->post(route('terminals.processes'));
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($lost->id)->status);

        $this->travel(1)->minutes();
        $this->flushHeaders()->withToken(self::TOKEN)->post(route('terminals.processes'));
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($lost->id)->status);

        $this->withToken(self::TOKEN)->withHeader(LostProcesses::LIVE_HEADER, "ids={$live->id}")
            ->post(route('terminals.processes'));

        $this->assertNotSame(ProcessStatus::Running, Process::query()->findOrFail($lost->id)->status);
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($live->id)->status);
    }

    public function test_a_process_that_waited_long_stays_while_its_start_is_on_its_way_to_the_terminal(): void
    {
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        $run = $this->startedChat(self::TOKEN);
        $this->domain(CurrentRun::class)->enter(DriverRun::query()->findOrFail($run->id)->asResource());

        $data = CreateBackgroundProcessData::new('tests', 'npm test');
        [$first, $waiting] = $this->asActor($run->actorId, fn (): array => [
            $this->dispatch(new CreateBackgroundProcessCommand($data)),
            $this->dispatch(new CreateBackgroundProcessCommand($data)),
        ]);

        // It gets its place, and the terminal asks for work before the start of it is there.
        $this->travel(1)->minutes();
        Process::query()->findOrFail($waiting->id)->reserve();
        $this->withToken(self::TOKEN)->withHeader(LostProcesses::LIVE_HEADER, "ids={$first->id}")
            ->post(route('terminals.processes'))
            ->assertSuccessful();

        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($waiting->id)->status);
    }

    public function test_what_the_waiter_says_lives_is_seen_running_until_it_no_longer_says_so(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $launcher = $this->domain(TerminalProcessLauncher::class);
        $segmentId = '01JBBBBBBBBBBBBBBBBBBBBBBB';

        $this->withToken(self::TOKEN)->withHeader(LostProcesses::LIVE_HEADER, "ids={$segmentId}")
            ->post(route('terminals.processes'));

        $this->assertTrue($launcher->isSeenRunning($run->actorId, [$segmentId]));

        $this->travel(2)->minutes();
        $this->withToken(self::TOKEN)->withHeader(LostProcesses::LIVE_HEADER, 'ids=')
            ->post(route('terminals.processes'));

        $this->assertFalse($launcher->isSeenRunning($run->actorId, [$segmentId]));
    }

    public function test_the_processor_times_the_waiter_sends_are_kept_and_what_is_no_time_is_left_out(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $id = '01JBBBBBBBBBBBBBBBBBBBBBBB';

        foreach (["{$id}=1.50,nonsense,x=2", "{$id}=2.75,{$id}x=9"] as $header) {
            $this->withToken(self::TOKEN)->withHeader(ProcessorTimeRecorder::TIMES_HEADER, $header)
                ->post(route('terminals.processes'))
                ->assertNoContent();
            $this->travel(1)->minutes();
        }

        $times = $this->app->make(ProcessorTimeCache::class);

        $this->assertSame(ProcessorUse::Working, $times->useOf($run->actorId, [$id]));
        $this->assertSame(ProcessorUse::Unknown, $times->useOf($run->actorId, ['x', "{$id}x"]));
    }

    public function test_the_memory_the_waiter_sends_is_kept_and_what_is_no_memory_is_left_out(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $reports = $this->app->make(ReportedMemoryCache::class);

        foreach (['total=25769803776,short=yes', 'total=1,short=no', 'nonsense'] as $header) {
            $this->withToken(self::TOKEN)->withHeader(MachineMemoryRecorder::MEMORY_HEADER, $header)
                ->post(route('terminals.processes'))
                ->assertNoContent();
        }

        $this->assertTrue($reports->isShort($run->actorId));
        $this->assertSame(25_769_803_776, $reports->totalBytes()->get());
    }

    public function test_a_waiter_that_tells_its_memory_hears_how_much_one_container_may_use(): void
    {
        $this->startedChat(self::TOKEN);

        $shares = $this->app->make(MachineShares::class);
        $told = $this->withToken(self::TOKEN)
            ->withHeader(MachineMemoryRecorder::MEMORY_HEADER, 'total=25769803776,short=no')
            ->post(route('terminals.processes'));

        $told->assertHeader(MachineMemoryRecorder::CONTAINER_HEADER, (string) $shares->containerBytes()->get());

        $this->flushHeaders();

        $this->withToken(self::TOKEN)->post(route('terminals.processes'))
            ->assertHeaderMissing(MachineMemoryRecorder::CONTAINER_HEADER);
    }

    public function test_a_command_the_driver_moved_to_the_background_is_no_lost_process_of_the_waiter(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $moved = $this->moveCommandToBackground($run->id);

        $this->travel(5)->minutes();
        $this->withToken(self::TOKEN)->withHeader(LostProcesses::LIVE_HEADER, 'ids=')
            ->post(route('terminals.processes'));

        $this->assertSame(ProcessStatus::Running, $moved->refresh()->status);
    }

    public function test_a_command_the_driver_moved_ends_once_the_waiter_that_named_it_has_nothing_of_it_left(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $moved = $this->moveCommandToBackground($run->id);
        $segmentId = $this->startSegmentOf($moved);

        $statusAfter = function (string $ids) use ($moved): ProcessStatus {
            $this->withToken(self::TOKEN)->withHeader(LostProcesses::COMMANDS_HEADER, "ids={$ids}")
                ->post(route('terminals.processes'));

            return $moved->refresh()->status;
        };

        $this->travel(1)->minutes();

        // One the waiter never named may run without a file.
        $this->assertSame(ProcessStatus::Running, $statusAfter(''));
        $this->assertSame(ProcessStatus::Running, $statusAfter("another,{$segmentId}"));
        $this->assertSame(ProcessStatus::Finished, $statusAfter('another'));
    }

    public function test_a_segment_the_waiter_names_whose_start_never_arrived_is_known_to_run(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $moved = $this->moveCommandToBackground($run->id);
        $segmentId = $this->recordSegmentOf($moved);
        $segments = $this->domain(ShellSegmentReader::class);

        $this->assertFalse($segments->segmentsOfCall($moved->tool_call_id)->isRunning());

        $this->withToken(self::TOKEN)->withHeader(LostProcesses::COMMANDS_HEADER, "ids={$segmentId}")
            ->post(route('terminals.processes'));

        $this->assertTrue($segments->segmentsOfCall($moved->tool_call_id)->isRunning());
    }

    public function test_a_process_whose_start_never_arrived_is_sent_again_and_ended_only_once_the_sends_run_out(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $this->domain(CurrentRun::class)->enter(DriverRun::query()->findOrFail($run->id)->asResource());
        $process = $this->asActor($run->actorId, fn (): mixed => $this->dispatch(
            new CreateBackgroundProcessCommand(CreateBackgroundProcessData::new('lost answer', 'sleep 60')),
        ));
        $poll = fn () => $this->flushHeaders()->withToken(self::TOKEN)->withHeader(LostProcesses::LIVE_HEADER, 'ids=')
            ->post(route('terminals.processes'));

        foreach (range(1, 3) as $send) {
            $poll()->assertJsonPath('starts.0.process', $process->id);
            $this->assertSame(
                ProcessStatus::Running,
                Process::query()->findOrFail($process->id)->status,
                "send {$send}",
            );
            $this->travel(21)->seconds();
        }

        $poll()->assertNoContent();

        $this->assertNotSame(ProcessStatus::Running, Process::query()->findOrFail($process->id)->status);
    }

    public function test_the_waiter_of_an_ended_run_still_stops_its_processes_but_starts_and_wakes_nothing(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $this->domain(CurrentRun::class)->enter(DriverRun::query()->findOrFail($run->id)->asResource());
        $running = $this->asActor($run->actorId, fn (): mixed => $this->dispatch(
            new CreateBackgroundProcessCommand(CreateBackgroundProcessData::new('tests', 'sleep 60')),
        ));
        $this->withToken(self::TOKEN)->post(route('terminals.processes'))->assertOk();
        $this->dispatch(new EndDriverRunCommand($run->id));

        $late = new ProcessStartOptions('process-1', $run->actorId, $run->id, 'npm test', 'process-token');
        $this->domain(TerminalProcessLauncher::class)->start($late);

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))
            ->assertNoContent()
            ->assertHeader(TakeTerminalProcessWorkController::POLL_HEADER, 'yes');

        $this->withToken(self::TOKEN)->withHeader(LostProcesses::LIVE_HEADER, "ids={$running->id}")
            ->post(route('terminals.processes'))
            ->assertOk()
            ->assertJsonPath('starts', [])
            ->assertJsonPath('stops', [$running->id]);

        $this->withToken(self::TOKEN)->withHeader(LostProcesses::LIVE_HEADER, 'ids=')
            ->post(route('terminals.processes'))
            ->assertNoContent();

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))->assertUnauthorized();
        $this->withToken(self::TOKEN)->post(route('terminals.processes'))->assertUnauthorized();
        $this->withToken(self::TOKEN)->post(route('terminals.subagents'))->assertUnauthorized();
    }

    public function test_the_waiter_gets_no_cookie_as_it_keeps_no_session(): void
    {
        $this->startedChat(self::TOKEN);

        $response = $this->withToken(self::TOKEN)->post(route('terminals.processes'));

        $this->assertSame([], $response->headers->getCookies());
    }

    public function test_a_waiter_without_a_live_run_is_refused(): void
    {
        $this->withToken('no-such-run')->post(route('terminals.wake'))->assertUnauthorized();
    }

    public function test_the_idle_request_returns_when_work_arrives_during_the_long_poll(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $data = HoldAgentNoticeData::new('message:7', 'Message 7 waits for you.');

        Sleep::whenFakingSleep(fn () => $this->dispatch(new HoldAgentNoticeCommand($run->actorId, $data)));

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))->assertOk();
        Sleep::assertSleptTimes(1);
    }

    public function test_an_idle_waiter_switches_to_process_polling_to_pick_up_a_start(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $start = new ProcessStartOptions('process-1', $run->actorId, $run->id, 'npm test', 'process-token');
        $launcher = $this->domain(TerminalProcessLauncher::class);

        Sleep::whenFakingSleep(fn () => $launcher->start($start));

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))
            ->assertNoContent()
            ->assertHeader(TakeTerminalProcessWorkController::POLL_HEADER, 'yes');
        Sleep::assertSleptTimes(1);

        $this->withToken(self::TOKEN)->post(route('terminals.processes'))
            ->assertOk()
            ->assertHeaderMissing(TakeTerminalProcessWorkController::POLL_HEADER)
            ->assertJsonPath('starts.0.process', 'process-1');
    }

    public function test_an_old_bundle_can_still_poll_both_original_addresses(): void
    {
        $this->startedChat(self::TOKEN);

        $this->withToken(self::TOKEN)->post('/hooks/journal/terminal-wake')->assertNoContent();
        $this->withToken(self::TOKEN)->post('/hooks/journal/terminal-processes')->assertNoContent();
        Sleep::assertNeverSlept();
    }

    public function test_a_waiter_can_take_a_start_and_a_wake_line_in_one_immediate_request(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $this->withToken(self::TOKEN)
            ->withHeader(TakeTerminalProcessWorkController::WAKE_HEADER, 'yes')
            ->post(route('terminals.processes'))
            ->assertNoContent();

        $start = new ProcessStartOptions('process-1', $run->actorId, $run->id, 'npm test', 'process-token');
        $this->domain(TerminalProcessLauncher::class)->start($start);
        $data = HoldAgentNoticeData::new('message:7', 'Message 7 waits for you.');
        $this->dispatch(new HoldAgentNoticeCommand($run->actorId, $data));

        $this->post(route('terminals.processes'))
            ->assertOk()
            ->assertJsonPath('starts.0.process', 'process-1')
            ->assertJsonPath('line', JournalPrompt::of(__('agents.prompts.message_waiting')))
            ->assertHeader(WakeTerminalDriverController::DELIVERY_METHOD_HEADER, DeliveryMethod::Queue->value);

        $this->post(route('terminals.processes'))->assertNoContent();
        Sleep::assertNeverSlept();
    }

    public function test_a_waiter_blocks_only_the_wake_line_while_it_has_a_line_to_deliver(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $data = HoldAgentNoticeData::new('message:7', 'Message 7 waits for you.');
        $this->dispatch(new HoldAgentNoticeCommand($run->actorId, $data));
        $this->dispatch(new StopDriverRunCommand($run->id));

        $this->withToken(self::TOKEN)
            ->withHeader(TakeTerminalProcessWorkController::WAKE_HEADER, 'no')
            ->withHeader(TakeTerminalProcessWorkController::INTERRUPTS_HEADER, 'yes')
            ->post(route('terminals.processes'))
            ->assertNoContent()
            ->assertHeader(
                WakeTerminalDriverController::DELIVERY_METHOD_HEADER,
                WakeTerminalDriverController::INTERRUPT_WAY,
            );

        $this->post(route('terminals.processes'))->assertNoContent();
        $this->withHeader(TakeTerminalProcessWorkController::WAKE_HEADER, 'yes')
            ->post(route('terminals.processes'))
            ->assertOk()
            ->assertJsonPath('line', JournalPrompt::of(__('agents.prompts.message_waiting')));
    }

    public function test_the_signal_advances_only_after_a_notice_is_committed(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $signal = $this->workSignal();
        $original = File::get($signal);

        DB::transaction(function () use ($run, $signal, $original): void {
            $data = HoldAgentNoticeData::new('message:7', 'Message 7 waits for you.');
            $this->dispatch(new HoldAgentNoticeCommand($run->actorId, $data));

            $this->assertSame($original, File::get($signal));
        });

        $afterFirst = File::get($signal);
        $this->assertGreaterThan((int) $original, (int) $afterFirst);

        $next = HoldAgentNoticeData::new('message:8', 'Message 8 waits for you.');
        $this->dispatch(new HoldAgentNoticeCommand($run->actorId, $next));
        $afterNext = File::get($signal);
        $this->assertGreaterThan((int) $afterFirst, (int) $afterNext);

        DB::beginTransaction();

        try {
            $rolledBack = HoldAgentNoticeData::new('message:9', 'Message 9 waits for you.');
            $this->dispatch(new HoldAgentNoticeCommand($run->actorId, $rolledBack));
        } finally {
            DB::rollBack();
        }

        $this->assertSame($afterNext, File::get($signal));
    }

    public function test_process_starts_stops_and_interrupts_advance_the_same_signal(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $signal = $this->workSignal();
        $original = (int) File::get($signal);
        $queue = $this->domain(TerminalProcessQueue::class);
        $start = new ProcessStartOptions('process-1', $run->actorId, $run->id, 'npm test', 'process-token');
        $this->domain(TerminalProcessLauncher::class)->start($start);

        $started = (int) File::get($signal);
        $this->assertGreaterThan($original, $started);

        $queue->take($run->id, [], []);
        $queue->addStop($run->id, 'process-1');
        $stopped = (int) File::get($signal);
        $this->assertGreaterThan($started, $stopped);

        $this->dispatch(new StopDriverRunCommand($run->id));
        $this->assertGreaterThan($stopped, (int) File::get($signal));
    }

    public function test_signal_cleanup_keeps_a_live_file_and_removes_it_when_the_run_ends(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $signal = $this->workSignal();
        $orphan = dirname($signal).'/'.str_repeat('f', 64);
        File::put($orphan, '1');

        $this->domain(DriverWorkSignals::class)->removeOrphans();

        $this->assertFileExists($signal);
        $this->assertFileDoesNotExist($orphan);

        $this->dispatch(new EndDriverRunCommand($run->id));
        $this->assertFileDoesNotExist($signal);
    }

    public function test_an_idle_poll_locks_nothing_and_reads_no_payload(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $this->report($run->id, 'UserPromptSubmit', ['prompt' => 'Go on.']);
        $this->workSignal();

        $this->travel(4)->minutes();

        $poll = fn (): TestResponse => $this->withToken(self::TOKEN)
            ->withHeader(TakeTerminalProcessWorkController::SIGNAL_HEADER, 'yes')
            ->withHeader(TakeTerminalProcessWorkController::WAKE_HEADER, 'yes')
            ->post(route('terminals.processes'))
            ->assertNoContent();

        $poll();

        $runs = [];
        $calls = [];

        $countCalls = function () use ($poll, &$calls): void {
            $calls = $this->queriesOn('driver_run_hook_calls', $poll);
        };

        $countRuns = function () use ($countCalls, &$runs): void {
            $runs = $this->queriesOn('driver_runs', $countCalls);
        };

        $frames = $this->queriesOn('actor_frames', $countRuns);

        $this->assertCount(1, $frames, implode("\n", $frames));
        $this->assertSame([], array_filter($runs, static fn (string $sql): bool => str_contains($sql, 'for update')));
        $this->assertNotSame([], $calls);
        $this->assertSame([], array_filter($calls, static fn (string $sql): bool => str_contains($sql, 'select *')));
    }

    /**
     * Gets an authenticated waiter's signal and verifies the revision from before its first poll.
     */
    private function workSignal(): string
    {
        $folder = sys_get_temp_dir().'/driver-work-'.bin2hex(random_bytes(6));
        config(['journal.driver_work_signals' => $folder]);
        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($folder));
        $header = TakeTerminalProcessWorkController::SIGNAL_HEADER;

        $reply = $this->withToken(self::TOKEN)
            ->withHeader($header, 'yes')
            ->withHeader(TakeTerminalProcessWorkController::WAKE_HEADER, 'yes')
            ->post(route('terminals.processes'))
            ->assertNoContent();

        $offer = (string) $reply->headers->get($header);
        $this->assertMatchesRegularExpression('/\A[0-9a-f]{64}:[0-9]+\z/', $offer);
        [$name, $revision] = explode(':', $offer);
        $signal = $folder.'/'.$name;
        $this->assertSame($revision, File::get($signal));

        return $signal;
    }

    /**
     * Records the only segment of the command and its start, and gives its id.
     */
    private function startSegmentOf(Process $process): string
    {
        $id = $this->recordSegmentOf($process);
        $start = RecordShellSegmentSignalData::new(ShellSegmentSignal::Started, now()->getTimestamp(), 0);

        $this->dispatch(new RecordShellSegmentSignalCommand($id, $start));

        return $id;
    }

    /**
     * Records the only segment of the command, which nobody reported to have started, and gives its id.
     */
    private function recordSegmentOf(Process $process): string
    {
        $id = (string) Str::ulid();
        $segments = [WrappedSegmentData::from(['id' => $id, 'text' => $process->command])];

        $this->dispatch(new RecordShellSegmentsCommand(
            $process->actor_id,
            $process->tool_call_id,
            $process->command,
            $process->command,
            $segments,
        ));

        return $id;
    }

    /**
     * Records a hook call of the run.
     *
     * @param  string  $runId
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     * @return void
     */
    private function report(string $runId, string $event, array $payload): void
    {
        $call = new HookCall($event, $payload, ToolType::Other, shellCall: None::create(), toolSummary: None::create());

        $this->dispatch(new ReceiveHookCallCommand($runId, $call));
    }
}
