<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Drivers\Contracts\TerminalProcessReports;
use App\Drivers\DriverWorkSignals;
use App\Drivers\TerminalProcessLauncher;
use App\Engine\Drivers\Enums\DeliveryMethod;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Machine\MachineShares;
use App\Engine\Machine\ReportedMemoryCache;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ProcessorUse;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Lines\Data\WrappedSegmentData;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessorTimeCache;
use App\Engine\Shell\ProcessQueue;
use App\Engine\Shell\ProcessStartOptions;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Terminals\Commands\AskAboutTerminalUpdates\AskAboutTerminalUpdatesCommand;
use Domain\Terminals\Data\TerminalUpdateData;
use Domain\Terminals\Enums\WaiterAction;
use Domain\Terminals\Enums\WaiterHeader;
use Domain\Terminals\Http\Controllers\TakeTerminalProcessWorkController;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalUpdateLog;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\AssertableJournal;
use Tests\Support\MovesCommandsToBackground;

#[TestSubject(TakeTerminalProcessWorkController::class)]
final class TakeTerminalProcessWorkControllerTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use MovesCommandsToBackground;
    use StartsTerminalChats;

    private const string TOKEN = 'a-token-the-waiter-beside-the-driver-has';

    #[TestWith([false])]
    #[TestWith([true])]
    public function test_the_waiter_is_disconnected_when_its_chat_is_deleted(bool $usesClaude): void
    {
        $token = $usesClaude ? 'a-terminal-token' : self::TOKEN;
        $run = $usesClaude ? $this->startedClaudeChat() : $this->startedChat(self::TOKEN);
        $inboxId = InboxSubject::inboxIdOf($run->subject)->get();
        $this->report($run->id, 'UserPromptSubmit', ['prompt' => 'Go on.']);

        $this->journal->dispatched([
            new DeleteInboxCommand($inboxId),
        ], function (AssertableJournal $journal) use ($run, $token): void {
            $this->withToken($token)->post(route('terminals.processes'))->assertUnauthorized();
            $this->assertDatabaseHas('driver_runs', ['id' => $run->id, 'is_ended' => true, 'is_in_turn' => false]);
        });
    }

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

    public function test_a_waiter_that_asks_for_process_work_gets_the_interrupt_of_a_busy_turn_once(): void
    {
        $run = $this->startedChat(self::TOKEN);

        $this->report($run->id, 'UserPromptSubmit', ['prompt' => 'Go on.']);
        $this->dispatch(new StopDriverRunCommand($run->id));

        $way = WaiterHeader::DeliveryMethod->value;

        $this->withToken(self::TOKEN)->post(route('terminals.processes'))->assertHeaderMissing($way);

        $this->withHeader(WaiterHeader::TakesInterrupts->value, 'yes');

        $this->withToken(self::TOKEN)->post(route('terminals.processes'))
            ->assertHeader($way, WaiterAction::Interrupt->value);
        $this->withToken(self::TOKEN)->post(route('terminals.processes'))->assertHeaderMissing($way);
    }

    public function test_the_waiter_hears_when_the_journal_started_once_that_is_known(): void
    {
        $this->startedChat(self::TOKEN);
        $header = WaiterHeader::StartedAt->value;

        $this->withToken(self::TOKEN)->post(route('terminals.processes'))->assertHeaderMissing($header);

        config()->set('journal.started_at', 1_700_000_000);

        $this->withToken(self::TOKEN)->post(route('terminals.processes'))->assertHeader($header, '1700000000');
    }

    public function test_a_running_process_the_waiter_no_longer_has_is_ended_and_live_or_new_ones_stay(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $this->domain(CurrentRun::class)->enter(DriverRun::query()->findOrFail($run->id)->asResource());
        [$lost, $live] = $this->asActor($run->actorId, fn (): array => [
            $this->dispatch(new CreateBackgroundProcessCommand(CreateBackgroundProcessData::new('lost', 'sleep 60'))),
            $this->dispatch(new CreateBackgroundProcessCommand(CreateBackgroundProcessData::new('live', 'sleep 60'))),
        ]);

        $this->withToken(self::TOKEN)->withHeader(WaiterHeader::LiveProcesses->value, "ids={$lost->id},{$live->id}")
            ->post(route('terminals.processes'));
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($lost->id)->status);

        $this->travel(1)->minutes();
        $this->flushHeaders()->withToken(self::TOKEN)->post(route('terminals.processes'));
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($lost->id)->status);

        $this->withToken(self::TOKEN)->withHeader(WaiterHeader::LiveProcesses->value, "ids={$live->id}")
            ->post(route('terminals.processes'));

        $this->assertNotSame(ProcessStatus::Running, Process::query()->findOrFail($lost->id)->status);
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($live->id)->status);
    }

    public function test_a_lost_process_ends_with_what_it_printed_and_no_invented_code(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $this->domain(CurrentRun::class)->enter(DriverRun::query()->findOrFail($run->id)->asResource());
        $lost = $this->asActor($run->actorId, fn (): mixed => $this->dispatch(
            new CreateBackgroundProcessCommand(CreateBackgroundProcessData::new('lost', 'sleep 60')),
        ));
        $this->withToken(self::TOKEN)->withHeader(WaiterHeader::LiveProcesses->value, "ids={$lost->id}")
            ->post(route('terminals.processes'));
        $this->domain(TerminalProcessReports::class)->keepOutput($lost->id, 'built the image');

        $this->travel(1)->minutes();
        $this->withToken(self::TOKEN)->withHeader(WaiterHeader::LiveProcesses->value, 'ids=')
            ->post(route('terminals.processes'));

        $process = Process::query()->findOrFail($lost->id);
        $this->assertSame(ProcessStatus::Finished, $process->status);
        $this->assertFalse($process->exit_code->isDefined());
        $this->assertSame('built the image', $process->output->getOrElse(''));
    }

    public function test_a_waiter_confirming_a_stopping_process_is_gone_releases_it_at_once(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $this->domain(CurrentRun::class)->enter(DriverRun::query()->findOrFail($run->id)->asResource());
        $process = $this->asActor($run->actorId, fn (): mixed => $this->dispatch(
            new CreateBackgroundProcessCommand(CreateBackgroundProcessData::new('tests', 'sleep 60')),
        ));
        $this->withToken(self::TOKEN)->post(route('terminals.processes'))->assertOk();

        $started = RecordShellSegmentSignalData::new(ShellSegmentSignal::Started, now()->getTimestamp());
        $this->dispatch(new RecordShellSegmentSignalCommand($process->id, $started));
        $this->asActor($run->actorId, fn () => $this->dispatch(new StopProcessCommand($process->id)));

        $this->withToken(self::TOKEN)->withHeader(WaiterHeader::LiveProcesses->value, 'ids=')
            ->post(route('terminals.processes'))->assertSuccessful();

        $this->assertSame(ProcessStatus::Stopped, Process::query()->findOrFail($process->id)->status);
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
        $this->withToken(self::TOKEN)->withHeader(WaiterHeader::LiveProcesses->value, "ids={$first->id}")
            ->post(route('terminals.processes'))
            ->assertSuccessful();

        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($waiting->id)->status);
    }

    public function test_what_the_waiter_says_lives_is_seen_running_until_it_no_longer_says_so(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $launcher = $this->domain(TerminalProcessLauncher::class);
        $segmentId = '01JBBBBBBBBBBBBBBBBBBBBBBB';

        $this->withToken(self::TOKEN)->withHeader(WaiterHeader::LiveProcesses->value, "ids={$segmentId}")
            ->post(route('terminals.processes'));

        $this->assertTrue($launcher->isSeenRunning($run->actorId, [$segmentId]));

        $this->travel(2)->minutes();
        $this->withToken(self::TOKEN)->withHeader(WaiterHeader::LiveProcesses->value, 'ids=')
            ->post(route('terminals.processes'));

        $this->assertFalse($launcher->isSeenRunning($run->actorId, [$segmentId]));
    }

    public function test_the_processor_times_the_waiter_sends_are_kept_and_what_is_no_time_is_left_out(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $id = '01JBBBBBBBBBBBBBBBBBBBBBBB';

        foreach (["{$id}=1.50,nonsense,x=2", "{$id}=2.75,{$id}x=9"] as $header) {
            $this->withToken(self::TOKEN)->withHeader(WaiterHeader::ProcessorTimes->value, $header)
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
            $this->withToken(self::TOKEN)->withHeader(WaiterHeader::MachineMemory->value, $header)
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
            ->withHeader(WaiterHeader::MachineMemory->value, 'total=25769803776,short=no')
            ->post(route('terminals.processes'));

        $told->assertHeader(WaiterHeader::ContainerMemory->value, (string) $shares->containerBytes()->get());

        $this->flushHeaders();

        $this->withToken(self::TOKEN)->post(route('terminals.processes'))
            ->assertHeaderMissing(WaiterHeader::ContainerMemory->value);
    }

    public function test_a_command_the_driver_moved_to_the_background_is_no_lost_process_of_the_waiter(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $moved = $this->moveCommandToBackground($run->id);

        $this->travel(5)->minutes();
        $this->withToken(self::TOKEN)->withHeader(WaiterHeader::LiveProcesses->value, 'ids=')
            ->post(route('terminals.processes'));

        $this->assertSame(ProcessStatus::Running, $moved->refresh()->status);
    }

    public function test_a_command_the_driver_moved_ends_once_the_waiter_that_named_it_has_nothing_of_it_left(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $moved = $this->moveCommandToBackground($run->id);
        $segmentId = $this->startSegmentOf($moved);

        $statusAfter = function (string $ids) use ($moved): ProcessStatus {
            $this->withToken(self::TOKEN)->withHeader(WaiterHeader::LiveCommands->value, "ids={$ids}")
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

        $this->withToken(self::TOKEN)->withHeader(WaiterHeader::LiveCommands->value, "ids={$segmentId}")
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
        $poll = fn () => $this->flushHeaders()
            ->withToken(self::TOKEN)
            ->withHeader(WaiterHeader::LiveProcesses->value, 'ids=')
            ->post(route('terminals.processes'));

        $report = fn (): TestResponse => $poll()->assertJsonPath('starts.0.process', $process->id);
        $queries = $this->queriesOn('processes', $report);
        $this->assertCount(2, $queries, implode("\n", $queries));
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($process->id)->status);
        $this->travel(21)->seconds();

        foreach (range(2, 3) as $send) {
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

    public function test_the_waiter_gets_no_cookie_as_it_keeps_no_session(): void
    {
        $this->startedChat(self::TOKEN);

        $response = $this->withToken(self::TOKEN)->post(route('terminals.processes'));

        $this->assertSame([], $response->headers->getCookies());
    }

    public function test_a_waiter_can_take_a_start_and_a_wake_line_in_one_immediate_request(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $this->withToken(self::TOKEN)
            ->withHeader(WaiterHeader::TakesWake->value, 'yes')
            ->post(route('terminals.processes'))
            ->assertNoContent();

        $start = new ProcessStartOptions('process-1', $run->actorId, $run->id, 'npm test', 'process-token');
        $this->domain(TerminalProcessLauncher::class)->start($start);
        $this->domain(TerminalProcessQueue::class)->addStop($run->id, 'process-2');
        $data = HoldAgentNoticeData::new('message:7', 'Message 7 waits for you.');
        $this->dispatch(new HoldAgentNoticeCommand($run->actorId, $data));

        $poll = fn (): TestResponse => $this->post(route('terminals.processes'))
            ->assertOk()
            ->assertJsonPath('starts.0.process', 'process-1')
            ->assertJsonPath('stops', ['process-2'])
            ->assertJsonPath('line', JournalPrompt::of(__('agents.prompts.message_waiting')))
            ->assertHeader(WaiterHeader::DeliveryMethod->value, DeliveryMethod::Queue->value);

        $queries = $this->queriesOn('terminal_process_work', $poll);
        $checks = array_filter($queries, static fn (string $sql): bool => str_starts_with($sql, 'select exists'));
        $this->assertCount(1, $checks, implode("\n", $queries));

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
            ->withHeader(WaiterHeader::TakesWake->value, 'no')
            ->withHeader(WaiterHeader::TakesInterrupts->value, 'yes')
            ->post(route('terminals.processes'))
            ->assertNoContent()
            ->assertHeader(
                WaiterHeader::DeliveryMethod->value,
                WaiterAction::Interrupt->value,
            );

        $this->post(route('terminals.processes'))->assertNoContent();
        $this->withHeader(WaiterHeader::TakesWake->value, 'yes')
            ->post(route('terminals.processes'))
            ->assertOk()
            ->assertJsonPath('line', JournalPrompt::of(__('agents.prompts.message_waiting')));
    }

    public function test_a_working_driver_gets_its_wake_line_after_the_turn_falls_silent(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $this->report($run->id, 'UserPromptSubmit', ['prompt' => 'Go on.']);
        $data = HoldAgentNoticeData::new('message:7', 'Message 7 waits for you.');
        $this->dispatch(new HoldAgentNoticeCommand($run->actorId, $data));

        $this->withToken(self::TOKEN)->post(route('terminals.processes'))
            ->assertNoContent()
            ->assertHeader(WaiterHeader::PollSoon->value, 'yes');

        $this->withHeader(WaiterHeader::TakesWake->value, 'yes')
            ->post(route('terminals.processes'))->assertNoContent();
        $this->travel(4)->minutes();

        $this->post(route('terminals.processes'))->assertOk()
            ->assertJsonPath('line', JournalPrompt::of(__('agents.prompts.message_waiting')));
        $this->post(route('terminals.processes'))->assertNoContent();
        Sleep::assertNeverSlept();
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_a_driver_that_compacts_gets_no_wake_line_until_it_is_done(bool $isInTurn): void
    {
        $run = $this->startedChat(self::TOKEN);

        $this->report($run->id, $isInTurn ? 'UserPromptSubmit' : 'Stop', []);
        $this->report($run->id, 'PreCompact', []);

        $this->dispatch(new HoldAgentNoticeCommand($run->actorId, HoldAgentNoticeData::new('message:7', 'Read it.')));

        $this->travel(10)->minutes();

        $this->withToken(self::TOKEN)->withHeader(WaiterHeader::TakesWake->value, 'yes')
            ->post(route('terminals.processes'))
            ->assertNoContent();

        $this->report($run->id, 'PostCompact', []);
        $this->report($run->id, 'Stop', []);

        $this->post(route('terminals.processes'))->assertOk()->assertJsonStructure(['line']);
    }

    public function test_a_compaction_that_never_ends_holds_the_wake_line_for_twenty_minutes_at_most(): void
    {
        $run = $this->startedChat(self::TOKEN);

        $this->report($run->id, 'UserPromptSubmit', []);
        $this->report($run->id, 'PreCompact', []);

        $this->dispatch(new HoldAgentNoticeCommand($run->actorId, HoldAgentNoticeData::new('message:7', 'Read it.')));

        $this->travel(21)->minutes();

        $this->withToken(self::TOKEN)->withHeader(WaiterHeader::TakesWake->value, 'yes')
            ->post(route('terminals.processes'))
            ->assertOk()
            ->assertJsonStructure(['line']);
    }

    public function test_a_driver_that_stopped_can_take_its_next_wake_line_immediately(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $this->report($run->id, 'UserPromptSubmit', ['prompt' => 'Go on.']);
        $this->report($run->id, 'Stop', ['last_assistant_message' => 'I went on.']);
        $data = HoldAgentNoticeData::new('message:7', 'Message 7 waits for you.');
        $this->dispatch(new HoldAgentNoticeCommand($run->actorId, $data));

        $this->withToken(self::TOKEN)->withHeader(WaiterHeader::TakesWake->value, 'yes')
            ->post(route('terminals.processes'))->assertOk()
            ->assertHeader(WaiterHeader::DeliveryMethod->value, DeliveryMethod::Queue->value)
            ->assertJsonPath('line', JournalPrompt::of(__('agents.prompts.message_waiting')));
        Sleep::assertNeverSlept();
    }

    public function test_an_ended_run_only_gets_stops_for_processes_it_left_running(): void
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

        $this->withHeader(WaiterHeader::TakesWake->value, 'yes')
            ->withHeader(WaiterHeader::LiveProcesses->value, "ids={$running->id}")
            ->post(route('terminals.processes'))
            ->assertOk()
            ->assertJsonPath('starts', [])
            ->assertJsonPath('stops', [$running->id])
            ->assertJsonMissingPath('line');

        $this->withHeader(WaiterHeader::LiveProcesses->value, 'ids=')
            ->post(route('terminals.processes'))->assertNoContent();
        $this->withToken(self::TOKEN)->post(route('terminals.processes'))->assertUnauthorized();
        $this->withToken(self::TOKEN)->post(route('terminals.subagents'))->assertUnauthorized();
    }

    public function test_a_waiter_without_a_live_run_is_refused(): void
    {
        $this->withToken('no-such-run')->post(route('terminals.processes'))->assertUnauthorized();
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
            ->withHeader(WaiterHeader::WorkSignal->value, 'yes')
            ->withHeader(WaiterHeader::TakesWake->value, 'yes')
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
        $this->assertCount(1, array_filter(
            $runs,
            static fn (string $sql): bool => str_contains($sql, 'token_hash'),
        ));
        $this->assertSame([], array_filter(
            $runs,
            static fn (string $sql): bool => str_contains($sql, 'for no key update'),
        ));
        $this->assertNotSame([], $calls);
        $this->assertSame([], array_filter($calls, static fn (string $sql): bool => str_contains($sql, 'select *')));
    }

    public function test_a_report_with_nothing_due_asks_few_queries(): void
    {
        $this->startedChat(self::TOKEN);
        $report = fn (): TestResponse => $this->withToken(self::TOKEN)->post(route('terminals.processes'));

        $report();

        $queries = $this->questionsOf($report);

        // The run of the token, who waits for a start, what work waits, and an account chosen meanwhile.
        $this->assertLessThanOrEqual(4, count($queries), implode("\n", $queries));
    }

    /**
     * Gets an authenticated waiter's signal and verifies the revision from before its first poll.
     */
    private function workSignal(): string
    {
        $folder = sys_get_temp_dir().'/driver-work-'.bin2hex(random_bytes(6));
        config(['journal.driver_work_signals' => $folder]);
        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($folder));
        $header = WaiterHeader::WorkSignal->value;

        $reply = $this->withToken(self::TOKEN)
            ->withHeader($header, 'yes')
            ->withHeader(WaiterHeader::TakesWake->value, 'yes')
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

    public function test_a_waiting_codex_terminal_gets_the_question_about_newer_files_once(): void
    {
        $this->assertGetsTheQuestionOnce($this->startedChat(self::TOKEN), self::TOKEN);
    }

    public function test_a_waiting_claude_terminal_gets_the_question_about_newer_files_once(): void
    {
        $this->assertGetsTheQuestionOnce($this->startedClaudeChat(), 'a-terminal-token');
    }

    /**
     * Asserts that pressing Update changes the signal the waiter watches, and its next request brings the question.
     */
    private function assertGetsTheQuestionOnce(DriverRunResource $run, string $token): void
    {
        $chat = TerminalChat::query()->forRun($run->id)->sole();
        $log = $this->app->make(TerminalUpdateLog::class);
        $log->note($run->id, new TerminalUpdateData(needsUpdate: true, canAsk: true));
        $signals = $this->app->make(DriverWorkSignals::class);
        $name = DriverRun::query()->findOrFail($run->id)->workSignal();
        $before = $signals->offerTo($run->id, $name)->get();
        $header = __('terminals.update_offer.question_header');

        $this->dispatch(new AskAboutTerminalUpdatesCommand($chat->id));

        $this->assertNotSame($before, $signals->offerTo($run->id, $name)->get());
        $this->withToken($token)->post(route('terminals.processes'))->assertHeaderMissing($header);

        $this->withHeader(WaiterHeader::TakesUpdateQuestion->value, 'yes');

        $this->withToken($token)->post(route('terminals.processes'))->assertHeader($header, 'yes');
        $this->withToken($token)->post(route('terminals.processes'))->assertHeaderMissing($header);
    }
}
