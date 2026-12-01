<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\ChangeAgentModel\ChangeAgentModelCommand;
use App\Agents\Commands\CheckSignIn\CheckSignInCommand;
use App\Agents\Commands\DeliverAgent\DeliverAgentCommand;
use App\Agents\Commands\InterruptAgent\InterruptAgentCommand;
use App\Agents\Drivers\Commands\NotifyRequestProgress\NotifyRequestProgressCommand;
use App\Agents\Drivers\Commands\NotifyRuntimeActivity\NotifyRuntimeActivityCommand;
use App\Agents\Drivers\Commands\NotifyRuntimeActivity\NotifyRuntimeActivityHandler;
use App\Agents\Drivers\Commands\OpenHeadlessTurn\OpenHeadlessTurnCommand;
use App\Agents\Drivers\Contracts\DriverCatalogue;
use App\Agents\Drivers\Enums\PauseReason;
use App\Agents\Drivers\Enums\RequestOutcome;
use App\Agents\Drivers\Enums\RequestProgress;
use App\Agents\Drivers\Enums\RetriedAction;
use App\Agents\Drivers\Enums\RetryOutcome;
use App\Agents\Drivers\Exceptions\WorkerReportFailed;
use App\Agents\Drivers\Processes\ProcessDriverFactory;
use App\Agents\Drivers\Work\DriverWorker;
use App\Agents\Drivers\Work\RequestRetries;
use App\Bus\Contracts\CommandHandler;
use App\Events\Sessions\DriverRequestAccepted;
use App\Hosts\Commands\ClaimHostInstructions\ClaimHostInstructionsCommand;
use App\Hosts\Commands\CleanupHostInstructions\CleanupHostInstructionsCommand;
use App\Hosts\Commands\NotifyHostInventory\NotifyHostInventoryCommand;
use App\Hosts\Enums\HostProcessPurpose;
use App\Hosts\Enums\HostProcessStatus;
use App\Hosts\Protocol\HostInstructionType;
use App\Hosts\Protocol\HostProcessReportType;
use App\Hosts\Protocol\HostRefusal;
use App\Hosts\Protocol\Payloads\HostInventoryPayload;
use App\Jobs\ContinueAgentWhenDue;
use App\Listeners\ContinueAgentForAcceptedWork;
use App\Listeners\QueueDueRetry;
use App\Messages\Data\MessageTextData;
use App\Models\Agents\AgentRuntime;
use App\Models\Drivers\DriverRequest;
use App\Models\Drivers\RetryAttempt;
use App\Models\Hosts\HostInstruction;
use App\Models\Hosts\HostProcess;
use App\Processes\Enums\RuntimeActivity;
use App\Sessions\Commands\ResumeAgent\ResumeAgentCommand;
use App\Sessions\Contracts\AgentDirectory;
use App\Sessions\OpenedRuntime;
use App\States\StartPayloads\StopHoldStart;
use App\States\States;
use App\States\StopHoldState;
use App\Support\StackTransaction;
use App\Time\Contracts\Sleeper;
use App\Values\RetrySchedule;
use App\Values\StackTarget;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Events\Dispatcher as EventDispatcher;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Queue;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Support\Agents\TestAgent;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\FakeMonotonicClock;
use Tests\Support\FakeSleeper;
use Tests\Support\Hosts\TestHostInstruction;
use Tests\Support\Hosts\TestHostProcess;
use Tests\Support\TestIds;
use Tests\TestCase;

/**
 * A runtime the journal drives itself opens a turn for its waiting work only once its build and sign-in are proven,
 * one turn at a time, the prompt in the turn's argv; the next work waits for the turn to end and then resumes the
 * conversation.
 */
#[TestsCommand(OpenHeadlessTurnCommand::class)]
final class OpenHeadlessTurnTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = [
        'hosts', 'host_processes', 'host_instructions', 'agents', 'agent_sessions', 'session_tokens', 'agent_stacks',
        'hook_calls', 'agent_runtimes', 'driver_requests', 'driver_turns', 'accounts', 'active_accounts',
        'session_processes', 'session_requests', 'inboxes', 'inbox_members', 'links', 'users', 'retry_attempts',
    ];

    public function test_work_waits_for_the_proven_build_then_runs_one_turn_at_a_time(): void
    {
        $this->journal
            ->owner()
            ->chooseActiveAccounts()
            ->showDriverArrangements()
            ->idleAgent('Driven')
            ->enrollHost('Mac', [base_path()]);
        $this->journal->withAgent('Driven', fn (TestAgent $driven) => $driven
            ->openRuntime('Mac', base_path(), firstMessage: 'Run: ls.'));
        $opened = $this->journal->openedRuntimeOf('Driven');
        $this->journal->assertResult(0, $this->turnCount($opened->runtimeId));

        $this->journal->withAgent('Driven', fn (TestAgent $driven) => $driven->passBuildProbe('driven'));
        $this->journal->assertResult(0, $this->turnCount($opened->runtimeId));
        $folder = $this->journal->startOfSession($opened->sessionId)->directory;
        $status = json_encode(['loggedIn' => true, 'authMethod' => 'claude.ai', 'configDirectory' => $folder]);
        $signIn = $this->journal->hostProcessCalled('driven-sign-in')->id;
        $this->journal->asSystem(new CheckSignInCommand($signIn, (string) $status));
        $this->journal->withAgent('Driven', fn (TestAgent $driven) => $driven
            ->nameProcess('first', HostProcessPurpose::AgentTurn));

        $second = $this->journal->asOwner(new DeliverAgentCommand(
            $this->journal->agentCalled('Driven')->id,
            $opened->sessionId,
            'second',
            [new MessageTextData('And then: pwd.')],
        ));
        $this->journal->assertResult(1, $this->turnCount($opened->runtimeId));

        $this->endFirstTurn($opened);
        $this->journal->asSystem(new OpenHeadlessTurnCommand($opened->runtimeId));
        $this->journal->withAgent('Driven', fn (TestAgent $driven) => $driven
            ->nameProcess('second', HostProcessPurpose::AgentTurn));

        $this->journal->assertResult(
            ['Run: ls.', false, 'And then: pwd.', true, RequestProgress::Staged],
            [
                $this->promptOf('first'),
                in_array('--resume', $this->argvOf('first'), true),
                $this->promptOf('second'),
                in_array('--resume', $this->argvOf('second'), true),
                DriverRequest::query()->whereKey($second->requestId)->sole()->progress,
            ],
        );
    }

    /**
     * A model change runs nothing on a headless runtime: the next turn's start applies it and runs at the model, and
     * the runtime keeps the model for the starts after it.
     */
    public function test_a_model_change_is_applied_by_the_next_turn_start_and_shown_as_the_sessions_model(): void
    {
        $opened = $this->runtimeOnItsFirstTurn();
        $agentId = $this->journal->agentCalled('Driven')->id;
        $change = $this->journal->asOwner(
            new ChangeAgentModelCommand($agentId, $opened->sessionId, 'model-1', 'claude-haiku-5-5'),
        );
        $this->journal->asOwner(
            new DeliverAgentCommand($agentId, $opened->sessionId, 'second', [new MessageTextData('And then: pwd.')]),
        );

        $this->endFirstTurn($opened);
        $this->journal->asSystem(new OpenHeadlessTurnCommand($opened->runtimeId));
        $this->journal->withAgent('Driven', fn (TestAgent $driven) => $driven
            ->nameProcess('second', HostProcessPurpose::AgentTurn));

        $argv = $this->argvOf('second');
        $this->journal->assertResult(
            [RequestProgress::Applied, 'claude-haiku-5-5', 'claude-haiku-5-5', 'And then: pwd.', 'claude-haiku-5-5'],
            [
                DriverRequest::query()->whereKey($change->requestId)->sole()->progress,
                $argv[array_search('--model', $argv, true) + 1],
                AgentRuntime::query()->whereKey($opened->runtimeId)->sole()->requested_model,
                $this->promptOf('second'),
                $this->journal->asOwnerReading(
                    fn () => $this->app->make(AgentDirectory::class)->visibleAgent($agentId)->sessionModel,
                ),
            ],
        );
    }

    /**
     * The driven agent's runtime with its build and sign-in proven and its first turn, named first, running.
     */
    /**
     * A turn that answered and was then lost with its restarted host, before its exit was seen, is followed by the next
     * turn for work that arrived while it still looked live, as nothing else would take that work.
     */
    public function test_a_lost_turn_is_followed_by_a_turn_for_the_work_that_waits(): void
    {
        $opened = $this->runtimeOnItsFirstTurn();
        $this->journal->asOwner(new DeliverAgentCommand(
            $this->journal->agentCalled('Driven')->id,
            $opened->sessionId,
            'second',
            [new MessageTextData('And then: pwd.')],
        ));
        $this->journal->hostProcess('driven-sign-in', fn (TestHostProcess $signIn) => $signIn
            ->report(HostProcessReportType::Running)->report(HostProcessReportType::Exited, 0));
        [$firstOpen] = $this->journal->hostInstructionsOf('first');
        $this->journal->hostInstruction($firstOpen, fn (TestHostInstruction $instruction) => $instruction->answer())
            ->hostProcess('first', fn (TestHostProcess $first) => $first->report(HostProcessReportType::Running));
        $first = DriverRequest::query()->findOrFail($firstOpen->driver_request_id);
        $this->journal->asSystem(new NotifyRequestProgressCommand(
            $this->journal->hostCalled('Mac')->hostId,
            $first->id,
            $first->attempt_version,
            RequestProgress::Applied,
            AgentRuntime::query()->whereKey($opened->runtimeId)->sole()->conversation_id,
            null,
        ));
        $inventory = HostInventoryPayload::from([
            'protocol' => 1,
            'release' => '6.0.0',
            'answered_through' => $firstOpen->id,
            'capabilities' => [],
            'processes' => [],
        ]);

        $this->journal->asSystem(new NotifyHostInventoryCommand($this->journal->hostCalled('Mac')->hostId, $inventory));
        $this->journal->withAgent('Driven', fn (TestAgent $driven) => $driven
            ->nameProcess('second', HostProcessPurpose::AgentTurn));

        $this->journal->assertResult(
            [HostProcessStatus::Lost, 2, 'And then: pwd.'],
            [
                $this->journal->hostProcessCalled('first')->status,
                $this->turnCount($opened->runtimeId),
                $this->promptOf('second'),
            ],
        );
    }

    public function test_the_driver_continues_a_proven_runtime_whose_work_waits_by_opening_its_next_turn(): void
    {
        $opened = $this->runtimeOnItsFirstTurn();
        $this->journal->asOwner(new DeliverAgentCommand(
            $this->journal->agentCalled('Driven')->id,
            $opened->sessionId,
            'second',
            [new MessageTextData('And then: pwd.')],
        ));
        $this->endFirstTurn($opened);
        $runtime = AgentRuntime::query()->whereKey($opened->runtimeId)->sole();

        $this->journal->service(DriverCatalogue::class)->forRuntime($runtime)->continueAgent($runtime);

        $this->journal->assertResult(2, $this->turnCount($opened->runtimeId));
    }

    public function test_work_that_waited_while_stop_held_the_agent_opens_once_the_hold_is_released(): void
    {
        $opened = $this->runtimeOnItsFirstTurn();
        $target = new StackTarget($this->journal->agentCalled('Driven')->id, $opened->sessionId);
        $this->journal->pushState($target, $this->app->make(States::class)->makeAs(
            StopHoldState::class,
            new StopHoldStart($target),
        ));
        $this->journal->asOwner(new DeliverAgentCommand(
            $this->journal->agentCalled('Driven')->id,
            $opened->sessionId,
            'second',
            [new MessageTextData('And then: pwd.')],
        ));
        $this->endFirstTurn($opened);
        $heldTurns = $this->turnCount($opened->runtimeId);

        $this->journal->asOwner(new ResumeAgentCommand(
            $this->journal->agentCalled('Driven')->id,
            $opened->sessionId,
            PauseReason::Interrupted,
            'carry on',
        ));

        $this->journal->assertResult([1, 2], [$heldTurns, $this->turnCount($opened->runtimeId)]);
    }

    public function test_a_stop_that_came_after_its_turn_ended_stops_nothing_of_the_next_turn(): void
    {
        $opened = $this->runtimeOnItsFirstTurn();
        $agentId = $this->journal->agentCalled('Driven')->id;
        $stop = $this->journal->asOwner(new InterruptAgentCommand($agentId, $opened->sessionId, 'interrupt-1'));
        $this->travel(2)->seconds();
        $this->endFirstTurn($opened);
        $this->journal->asOwner(new ResumeAgentCommand($agentId, $opened->sessionId, PauseReason::Interrupted, 'go on'));

        $this->journal->asOwner(
            new DeliverAgentCommand($agentId, $opened->sessionId, 'second', [new MessageTextData('And then: pwd.')]),
        );
        $this->journal->withAgent('Driven', fn (TestAgent $driven) => $driven
            ->nameProcess('second', HostProcessPurpose::AgentTurn));

        $this->journal->hostProcess('second', fn (TestHostProcess $second) => $second
            ->report(HostProcessReportType::Running)->beginWorker()->drive());

        $settled = DriverRequest::query()->whereKey($stop->requestId)->sole();
        $this->journal->assertResult(
            [RequestProgress::Applied, RequestOutcome::AlreadyIdle, 'And then: pwd.', []],
            [
                $settled->progress,
                $settled->outcome,
                $this->promptOf('second'),
                array_filter(
                    $this->journal->hostInstructionsOf('second'),
                    fn (HostInstruction $instruction) => $instruction->type === HostInstructionType::Signal,
                ),
            ],
        );
    }

    /**
     * The turn's driver shows what the agent does: working while the turn runs, idle once it ended, and an idle agent
     * stays idle, not unknown, however long it waits for the next message.
     */
    public function test_a_turn_shows_its_agent_working_then_idle_and_idle_holds(): void
    {
        $opened = $this->runtimeOnItsFirstTurn();
        $this->journal->hostProcess('first', fn (TestHostProcess $first) => $first
            ->report(HostProcessReportType::Running)->beginWorker());
        $working = AgentRuntime::query()->whereKey($opened->runtimeId)->sole()->activity;

        $this->journal->hostProcess('first', fn (TestHostProcess $first) => $first
            ->report(HostProcessReportType::Exited, 0)->drive());
        $idle = AgentRuntime::query()->whereKey($opened->runtimeId)->sole();

        $this->journal->assertResult(
            [RuntimeActivity::Running, RuntimeActivity::Idle, false],
            [$working, $idle->activity, $idle->isStale(CarbonImmutable::now()->addHour())],
        );
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function retryTriggers(): iterable
    {
        yield 'delayed job' => [true];

        yield 'sweep after a lost job' => [false];
    }

    #[DataProvider('retryTriggers')]
    public function test_an_unclaimed_open_retries_once_after_its_wait(bool $isJobUsed): void
    {
        $now = CarbonImmutable::now()->startOfSecond();
        $this->journal->useServerClockAt($now);
        $opened = $this->runtimeOnItsFirstTurn();
        [$first] = $this->journal->hostInstructionsOf('first');
        $request = DriverRequest::query()->findOrFail($first->driver_request_id);
        $this->journal->moveServerClockTo($first->expires_at->addSecond())
            ->asSystem(new CleanupHostInstructionsCommand());

        $attempt = RetryAttempt::query()->ofSession($opened->sessionId)->sole();
        $this->assertSame([$request->id, 5, 1], [$attempt->driver_request_id, $attempt->wait_seconds, $attempt->retry]);
        $this->assertSame(HostProcessStatus::Lost, $this->journal->hostProcessCalled('first')->refresh()->status);
        $retries = $this->journal->service(RequestRetries::class);
        $job = new ContinueAgentWhenDue($attempt->id);
        $this->journal->moveServerClockTo($attempt->retry_at->subSecond());
        $job->handle($retries);
        $this->assertSame(1, $this->turnCount($opened->runtimeId));

        $this->journal->moveServerClockTo($attempt->retry_at);

        if ($isJobUsed) {
            $job->handle($retries);
        } else {
            $retries->cleanup();
        }

        $retries->cleanup();
        $job->handle($retries);
        $this->assertSame(2, $this->turnCount($opened->runtimeId));
        $this->assertSame(RequestProgress::Staged, $request->refresh()->progress);
    }

    public function test_a_scheduled_retry_pushes_one_job_delayed_to_its_time(): void
    {
        Queue::fake([ContinueAgentWhenDue::class]);
        $attempt = $this->expiredOpenRetry();

        Queue::assertPushed(ContinueAgentWhenDue::class, 1);
        Queue::assertPushed(
            ContinueAgentWhenDue::class,
            fn (ContinueAgentWhenDue $job) => $job->attemptId === $attempt->id && $job->delay == $attempt->retry_at,
        );
    }

    public function test_the_due_job_runs_its_row_once_and_a_second_delivery_does_nothing(): void
    {
        $attempt = $this->expiredOpenRetry();
        $request = DriverRequest::query()->findOrFail($attempt->driver_request_id);
        $retries = $this->journal->service(RequestRetries::class);
        $this->journal->moveServerClockTo($attempt->retry_at);

        $retries->runDue($attempt->id);
        $retries->runDue($attempt->id);

        $this->assertSame(2, $this->turnCount($request->agent_runtime_id));
        $this->assertNotNull($attempt->refresh()->ran_at);
    }

    public function test_a_due_job_of_a_request_that_moved_to_another_version_is_skipped(): void
    {
        $attempt = $this->expiredOpenRetry();
        $request = DriverRequest::query()->findOrFail($attempt->driver_request_id);
        $this->journal->service(StackTransaction::class)->run(fn () => $request->retrySafely());
        $this->journal->moveServerClockTo($attempt->retry_at);

        $this->journal->service(RequestRetries::class)->runDue($attempt->id);

        $this->assertSame(1, $this->turnCount($request->agent_runtime_id));
        $this->assertNull($attempt->refresh()->ran_at);
    }

    public function test_a_push_that_throws_is_reported_and_the_row_stays_due(): void
    {
        $jobs = Mockery::mock(Dispatcher::class);
        $jobs->shouldReceive('dispatch')->andThrow(new RuntimeException('The queue is down.'));
        $this->app->when(QueueDueRetry::class)->needs(Dispatcher::class)->give(fn () => $jobs);
        $this->journal->expectListenerFailure(QueueDueRetry::class);

        $attempt = $this->expiredOpenRetry();

        $this->assertSame([null, null], [$attempt->ran_at, $attempt->outcome]);
        $this->assertSame(
            [$attempt->id],
            RetryAttempt::query()->due($attempt->retry_at)->pluck('id')->all(),
        );
    }

    public function test_an_expired_open_its_host_had_claimed_leaves_delivery_uncertain(): void
    {
        $this->journal->useServerClockAt(CarbonImmutable::now()->startOfSecond());
        $opened = $this->runtimeOnItsFirstTurn();
        [$first] = $this->journal->hostInstructionsOf('first');
        $this->journal->asSystem(new ClaimHostInstructionsCommand($first->host_id, 10));
        $this->assertNotNull($first->refresh()->claimed_at);
        $this->journal->hostInstruction($first, fn (TestHostInstruction $open) => $open->refuse(HostRefusal::Expired));

        $request = DriverRequest::query()->findOrFail($first->driver_request_id);
        $this->assertSame(RequestProgress::DeliveryUncertain, $request->progress);
        $this->assertSame(1, $this->turnCount($opened->runtimeId));
        $this->assertFalse(RetryAttempt::query()->ofSession($opened->sessionId)->exists());
    }

    public function test_an_open_refused_for_its_image_ends_unavailable_with_no_retry_and_nothing_staged(): void
    {
        $opened = $this->runtimeOnItsFirstTurn();
        [$first] = $this->journal->hostInstructionsOf('first');
        $facts = ['fault' => 'daemon_unavailable', 'reference' => 'journal-driver-claude-code:000000000000'];
        $this->journal->hostInstruction(
            $first,
            fn (TestHostInstruction $open) => $open->refuseWith(HostRefusal::ImageFault, $facts),
        );

        $request = DriverRequest::query()->findOrFail($first->driver_request_id);
        $this->assertSame(
            [RequestProgress::Unavailable, RequestOutcome::Refused],
            [$request->progress, $request->outcome],
        );
        $this->assertFalse(RetryAttempt::query()->ofSession($opened->sessionId)->exists());
        $this->assertSame(1, $this->turnCount($opened->runtimeId));
    }

    public function test_the_start_is_settled_when_the_last_retry_of_an_expired_open_is_spent(): void
    {
        $this->journal->useServerClockAt(CarbonImmutable::now()->startOfSecond());
        $opened = $this->runtimeOnItsFirstTurn();
        [$first] = $this->journal->hostInstructionsOf('first');
        $requestId = $first->driver_request_id;
        $this->assertNotNull($requestId);
        $retries = $this->journal->service(RequestRetries::class);

        // The open of each attempt expires unclaimed: three retries open it again, the fourth expiry ends the series.
        foreach (range(1, RetrySchedule::RETRY_LIMIT + 1) as $expiry) {
            $attempt = DriverRequest::query()->findOrFail($requestId)->attempt_version;
            $open = HostInstruction::query()->where('idempotency_key', "{$requestId}:open:{$attempt}")->first();
            $this->assertNotNull($open, "attempt {$attempt} has no open order");
            $this->journal->moveServerClockTo($open->expires_at->addSecond())
                ->asSystem(new CleanupHostInstructionsCommand());
            $due = RetryAttempt::query()->ofSession($opened->sessionId)->whereNull('outcome')->first();

            if ($due !== null) {
                $this->journal->moveServerClockTo($due->retry_at);
                $retries->runDue($due->id);
            }
        }

        $series = RetryAttempt::query()->ofSession($opened->sessionId)->orderBy('retry')->limit(4)->get();
        $this->assertSame(
            [RetryOutcome::Failed, RetryOutcome::Failed, RetryOutcome::Abandoned],
            $series->pluck('outcome')->all(),
        );
        $this->assertTrue($this->journal->startOfSession($opened->sessionId)->refresh()->isRefused());
    }

    public function test_a_late_resume_of_an_expired_opens_process_reports_nothing_for_the_new_attempt(): void
    {
        $attempt = $this->expiredOpenRetry();
        $process = $this->journal->hostProcessCalled('first')->refresh();
        $runtime = AgentRuntime::query()->findOrFail($process->agent_runtime_id);
        $driver = $this->journal->service(ProcessDriverFactory::class)->for($process, $runtime->process_generation);

        $actions = $driver->resume([], []);

        $reports = array_filter(
            $actions->commands,
            fn (object $command) => $command instanceof NotifyRequestProgressCommand,
        );
        $this->assertSame([], $reports);
        $request = DriverRequest::query()->findOrFail($attempt->driver_request_id);
        $this->assertSame(RequestProgress::Accepted, $request->progress);
    }

    public function test_a_worker_report_that_fails_twice_waits_five_then_ten_seconds(): void
    {
        $opened = $this->runtimeOnItsFirstTurn();
        $this->journal->hostProcess('first', fn (TestHostProcess $turn) => $turn->report(HostProcessReportType::Running));
        $clock = $this->failActivityReports(2);
        $this->journal->service(DriverWorker::class)->begin($this->journal->hostProcessCalled('first')->id);

        $history = RetryAttempt::query()->ofSession($opened->sessionId)->orderBy('retry')->limit(4)->get();
        $this->assertSame([5, 10], $history->pluck('wait_seconds')->all());
        $this->assertSame([RetryOutcome::Failed, RetryOutcome::Succeeded], $history->pluck('outcome')->all());
        $this->assertSame(15_000_000_000, $clock->nanoseconds());
    }

    public function test_the_worker_exits_with_failure_after_exhausting_its_report_retries(): void
    {
        $opened = $this->runtimeOnItsFirstTurn();
        Exceptions::fake();
        $process = $this->journal->hostProcessCalled('first');
        $this->journal->hostProcess('first', fn (TestHostProcess $turn) => $turn->report(HostProcessReportType::Running));
        $clock = $this->failActivityReports(4);
        $this->artisan('drivers:work', ['process' => $process->id])->assertFailed();

        Exceptions::assertReported(WorkerReportFailed::class);
        $last = RetryAttempt::query()->ofSession($opened->sessionId)->orderByDesc('retry')->firstOrFail();
        $this->assertSame(RetryOutcome::Abandoned, $last->outcome);
        $this->assertSame(35_000_000_000, $clock->nanoseconds());
    }

    private function failActivityReports(int $failures): FakeMonotonicClock
    {
        $clock = new FakeMonotonicClock();
        $this->app->instance(Sleeper::class, new FakeSleeper($clock));
        $handler = $this->journal->service(NotifyRuntimeActivityHandler::class);
        $this->app->instance(NotifyRuntimeActivityHandler::class, new class($handler, $failures) implements CommandHandler
        {
            public function __construct(private NotifyRuntimeActivityHandler $handler, private int $failures) {}

            public function handle(NotifyRuntimeActivityCommand $command): void
            {
                if ($this->failures-- > 0) {
                    throw new RuntimeException('The activity report did not commit.');
                }

                $this->handler->handle($command);
            }
        });

        return $clock;
    }

    public function test_the_job_and_the_sweep_both_firing_for_one_row_run_it_once(): void
    {
        $attempt = $this->expiredOpenRetry();
        $request = DriverRequest::query()->findOrFail($attempt->driver_request_id);
        $retries = $this->journal->service(RequestRetries::class);
        $this->journal->moveServerClockTo($attempt->retry_at);

        $retries->runDue($attempt->id);
        $retries->cleanup();

        $this->assertSame(2, $this->turnCount($request->agent_runtime_id));
    }

    public function test_a_row_whose_push_failed_is_run_by_the_sweep(): void
    {
        $jobs = Mockery::mock(Dispatcher::class);
        $jobs->shouldReceive('dispatch')->andThrow(new RuntimeException('The queue is down.'));
        $this->app->when(QueueDueRetry::class)->needs(Dispatcher::class)->give(fn () => $jobs);
        $this->journal->expectListenerFailure(QueueDueRetry::class);
        $attempt = $this->expiredOpenRetry();
        $request = DriverRequest::query()->findOrFail($attempt->driver_request_id);
        $this->journal->moveServerClockTo($attempt->retry_at);

        $this->journal->service(RequestRetries::class)->cleanup();

        $this->assertSame(2, $this->turnCount($request->agent_runtime_id));
        $this->assertNotNull($attempt->refresh()->ran_at);
    }

    public function test_the_sweep_cancels_the_waiting_retries_of_a_held_runtime(): void
    {
        $attempt = $this->expiredOpenRetry();
        $request = DriverRequest::query()->findOrFail($attempt->driver_request_id);
        $runtime = AgentRuntime::query()->findOrFail($request->agent_runtime_id);
        $this->journal->service(StackTransaction::class)->run(fn () => $runtime->pauseFor(PauseReason::NeedsAttention));
        $this->journal->moveServerClockTo($attempt->retry_at);

        $this->journal->service(RequestRetries::class)->cleanup();

        $this->assertSame(1, $this->turnCount($runtime->id));
        $this->assertSame([RetryOutcome::Cancelled, null], [$attempt->refresh()->outcome, $attempt->ran_at]);
    }

    public function test_a_swept_row_that_throws_does_not_stop_the_rows_after_it(): void
    {
        Exceptions::fake();
        $attempt = $this->expiredOpenRetry();
        $request = DriverRequest::query()->findOrFail($attempt->driver_request_id);
        $lost = $this->journal->service(StackTransaction::class)->run(fn () => RetryAttempt::create(
            null,
            RetriedAction::RequestTurn,
            1,
            'The turn request failed.',
            $attempt->retry_at->subMinute(),
        ));
        RetryAttempt::query()->whereKey($lost->id)->update(['agent_runtime_id' => TestIds::of(404)]);
        $this->journal->moveServerClockTo($attempt->retry_at);

        $this->journal->service(RequestRetries::class)->cleanup();

        $this->assertSame(2, $this->turnCount($request->agent_runtime_id));
    }

    public function test_a_continuing_listener_that_throws_is_retried_by_a_continue_row_that_opens_the_turn_once(): void
    {
        $opened = $this->firstTurnEnded();
        $this->failOnce(ContinueAgentForAcceptedWork::class);
        $this->journal->expectListenerFailure(ContinueAgentForAcceptedWork::class);

        $this->deliverSecond($opened);

        $this->assertSame(1, $this->turnCount($opened->runtimeId));
        $retry = RetryAttempt::query()->ofSession($opened->sessionId)->sole();
        $this->assertSame([RetriedAction::Continue, 1, null], [$retry->action, $retry->retry, $retry->outcome]);
        $this->journal->moveServerClockTo($retry->retry_at);
        $retries = $this->journal->service(RequestRetries::class);
        $retries->runDue($retry->id);
        $retries->runDue($retry->id);
        $this->assertSame(2, $this->turnCount($opened->runtimeId));
        $this->assertSame(RetryOutcome::Succeeded, $retry->refresh()->outcome);
    }

    public function test_a_listener_that_continues_no_runtime_is_reported_and_not_retried(): void
    {
        $opened = $this->firstTurnEnded();
        $listener = function (): void {
            throw new RuntimeException('The notice store is down.');
        };
        $this->journal->service(EventDispatcher::class)->listen(DriverRequestAccepted::class, $listener);
        $this->journal->expectListenerFailure($listener);

        $this->deliverSecond($opened);

        $this->assertFalse(RetryAttempt::query()->ofSession($opened->sessionId)->exists());
        $this->assertSame(2, $this->turnCount($opened->runtimeId));
    }

    public function test_a_continuation_that_keeps_failing_gives_up_after_its_third_retry(): void
    {
        $opened = $this->firstTurnEnded();
        $this->failOnce(ContinueAgentForAcceptedWork::class);
        $this->journal->expectListenerFailure(ContinueAgentForAcceptedWork::class);
        $this->deliverSecond($opened);
        $drivers = Mockery::mock(DriverCatalogue::class);
        $drivers->shouldReceive('forRuntime')->andThrow(new RuntimeException('The driver is down.'));
        $this->app->when(RequestRetries::class)->needs(DriverCatalogue::class)->give(fn () => $drivers);
        Exceptions::fake();

        foreach ([1, 2, 3] as $retry) {
            $due = RetryAttempt::query()->ofSession($opened->sessionId)->where('retry', $retry)->sole();
            $this->journal->moveServerClockTo($due->retry_at);
            $this->journal->service(RequestRetries::class)->runDue($due->id);
        }

        $series = RetryAttempt::query()->ofSession($opened->sessionId)->orderBy('retry')->limit(4)->get();
        $this->assertSame([5, 10, 20], $series->pluck('wait_seconds')->all());
        $this->assertSame(
            [RetryOutcome::Failed, RetryOutcome::Failed, RetryOutcome::Abandoned],
            $series->pluck('outcome')->all(),
        );
    }

    public function test_a_continue_row_whose_continuation_opens_nothing_still_succeeds(): void
    {
        $opened = $this->firstTurnEnded();
        $retry = $this->journal->service(StackTransaction::class)->run(fn () => RetryAttempt::create(
            $opened->runtimeId,
            RetriedAction::Continue,
            1,
            'The continuation failed.',
            CarbonImmutable::now(),
        ));
        $this->journal->moveServerClockTo($retry->retry_at);

        $this->journal->service(RequestRetries::class)->runDue($retry->id);

        $this->assertSame(1, $this->turnCount($opened->runtimeId));
        $this->assertSame(RetryOutcome::Succeeded, $retry->refresh()->outcome);
    }

    public function test_a_continue_row_of_an_ended_runtime_is_cancelled(): void
    {
        $opened = $this->firstTurnEnded();
        $runtime = AgentRuntime::query()->findOrFail($opened->runtimeId);
        $retry = $this->journal->service(StackTransaction::class)->run(fn () => RetryAttempt::create(
            $opened->runtimeId,
            RetriedAction::Continue,
            1,
            'The continuation failed.',
            CarbonImmutable::now(),
        ));
        $this->journal->service(StackTransaction::class)->run(fn () => $runtime->closeAfterExit());
        $this->journal->moveServerClockTo($retry->retry_at);

        $this->journal->service(RequestRetries::class)->runDue($retry->id);

        $this->assertSame(RetryOutcome::Cancelled, $retry->refresh()->outcome);
    }

    /**
     * A runtime whose first turn ran and ended, so the next accepted message opens the next turn.
     */
    private function firstTurnEnded(): OpenedRuntime
    {
        $this->journal->useServerClockAt(CarbonImmutable::now()->startOfSecond());
        $opened = $this->runtimeOnItsFirstTurn();
        $this->endFirstTurn($opened);

        return $opened;
    }

    private function deliverSecond(OpenedRuntime $opened): void
    {
        $agentId = $this->journal->agentCalled('Driven')->id;
        $this->journal->asOwner(
            new DeliverAgentCommand($agentId, $opened->sessionId, 'second', [new MessageTextData('And then: pwd.')]),
        );
    }

    /**
     * Makes the listener's driver catalogue fail its first call, as a driver that is down for a moment.
     *
     * @param  class-string  $listener
     */
    private function failOnce(string $listener): void
    {
        $real = $this->journal->service(DriverCatalogue::class);
        $drivers = Mockery::mock(DriverCatalogue::class);
        $drivers->shouldReceive('forRuntime')->once()->andThrow(new RuntimeException('The driver is down.'));
        $drivers->shouldReceive('forRuntime')
            ->andReturnUsing(fn (AgentRuntime $runtime) => $real->forRuntime($runtime));
        $this->app->when($listener)->needs(DriverCatalogue::class)->give(fn () => $drivers);
    }

    /**
     * The retry an open its host never claimed schedules once the open expires and the instructions are swept.
     */
    private function expiredOpenRetry(): RetryAttempt
    {
        $this->journal->useServerClockAt(CarbonImmutable::now()->startOfSecond());
        $opened = $this->runtimeOnItsFirstTurn();
        [$first] = $this->journal->hostInstructionsOf('first');
        $this->journal->moveServerClockTo($first->expires_at->addSecond())
            ->asSystem(new CleanupHostInstructionsCommand());

        return RetryAttempt::query()->ofSession($opened->sessionId)->sole();
    }

    private function runtimeOnItsFirstTurn(): OpenedRuntime
    {
        $this->journal
            ->owner()
            ->chooseActiveAccounts()
            ->showDriverArrangements()
            ->idleAgent('Driven')
            ->enrollHost('Mac', [base_path()]);
        $this->journal->withAgent('Driven', fn (TestAgent $driven) => $driven
            ->openRuntime('Mac', base_path(), firstMessage: 'Run: ls.')
            ->passBuildProbe('driven'));
        $opened = $this->journal->openedRuntimeOf('Driven');
        $folder = $this->journal->startOfSession($opened->sessionId)->directory;
        $status = json_encode(['loggedIn' => true, 'authMethod' => 'claude.ai', 'configDirectory' => $folder]);
        $signIn = $this->journal->hostProcessCalled('driven-sign-in')->id;
        $this->journal->asSystem(new CheckSignInCommand($signIn, (string) $status));
        $this->journal->withAgent('Driven', fn (TestAgent $driven) => $driven
            ->nameProcess('first', HostProcessPurpose::AgentTurn));

        return $opened;
    }

    /**
     * The first turn's process exits and its driver reports the turn's request applied.
     */
    private function endFirstTurn(OpenedRuntime $opened): void
    {
        $this->journal->hostProcess('first', fn (TestHostProcess $first) => $first
            ->report(HostProcessReportType::Running)->report(HostProcessReportType::Exited, 0));
        $first = DriverRequest::query()->findOrFail($this->journal->hostInstructionsOf('first')[0]->driver_request_id);
        $this->journal->asSystem(new NotifyRequestProgressCommand(
            $this->journal->hostCalled('Mac')->hostId,
            $first->id,
            $first->attempt_version,
            RequestProgress::Applied,
            AgentRuntime::query()->whereKey($opened->runtimeId)->sole()->conversation_id,
            null,
        ));
    }

    private function turnCount(string $runtimeId): int
    {
        return HostProcess::query()
            ->where('agent_runtime_id', $runtimeId)
            ->where('purpose', HostProcessPurpose::AgentTurn)
            ->count();
    }

    /**
     * @return list<string>
     */
    private function argvOf(string $name): array
    {
        return $this->journal->payloadOf($this->journal->hostInstructionsOf($name)[0])['argv'];
    }

    private function promptOf(string $name): string
    {
        $argv = $this->argvOf($name);

        return $argv[array_key_last($argv)];
    }
}
