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
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\ProcessStartOptions;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Terminals\Enums\WaiterAction;
use Domain\Terminals\Enums\WaiterHeader;
use Domain\Terminals\Http\Controllers\WakeTerminalDriverController;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Sleep;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WakeTerminalDriverController::class)]
final class WakeTerminalDriverControllerTest extends EngineTestCase
{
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
            ->assertHeader(WaiterHeader::DeliveryMethod->value, DeliveryMethod::Queue->value);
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
            ->assertHeader(WaiterHeader::PollSoon->value, 'yes');
        Sleep::assertNeverSlept();

        $this->withToken(self::TOKEN)->post(route('terminals.processes'))
            ->assertNoContent()
            ->assertHeader(WaiterHeader::PollSoon->value, 'yes');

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
                WaiterHeader::DeliveryMethod->value,
                WaiterAction::Interrupt->value,
            );

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))->assertNoContent();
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
            ->assertHeader(WaiterHeader::PollSoon->value, 'yes');

        $this->withToken(self::TOKEN)->withHeader(WaiterHeader::LiveProcesses->value, "ids={$running->id}")
            ->post(route('terminals.processes'))
            ->assertOk()
            ->assertJsonPath('starts', [])
            ->assertJsonPath('stops', [$running->id]);

        $this->withToken(self::TOKEN)->withHeader(WaiterHeader::LiveProcesses->value, 'ids=')
            ->post(route('terminals.processes'))
            ->assertNoContent();

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))->assertUnauthorized();
        $this->withToken(self::TOKEN)->post(route('terminals.processes'))->assertUnauthorized();
        $this->withToken(self::TOKEN)->post(route('terminals.subagents'))->assertUnauthorized();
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
            ->assertHeader(WaiterHeader::PollSoon->value, 'yes');
        Sleep::assertSleptTimes(1);

        $this->withToken(self::TOKEN)->post(route('terminals.processes'))
            ->assertOk()
            ->assertHeaderMissing(WaiterHeader::PollSoon->value)
            ->assertJsonPath('starts.0.process', 'process-1');
    }

    public function test_an_old_bundle_can_still_poll_both_original_addresses(): void
    {
        $this->startedChat(self::TOKEN);

        $this->withToken(self::TOKEN)->post('/hooks/journal/terminal-wake')->assertNoContent();
        $this->withToken(self::TOKEN)->post('/hooks/journal/terminal-processes')->assertNoContent();
        Sleep::assertNeverSlept();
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
