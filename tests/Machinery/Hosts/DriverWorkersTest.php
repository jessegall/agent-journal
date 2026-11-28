<?php

declare(strict_types=1);

namespace Tests\Machinery\Hosts;

use App\Agents\Drivers\Commands\NotifyRuntimeActivity\NotifyRuntimeActivityCommand;
use App\Agents\Drivers\Commands\OpenHeadlessTurn\OpenHeadlessTurnCommand;
use App\Agents\Drivers\Commands\OpenHeadlessTurn\OpenHeadlessTurnHandler;
use App\Agents\Drivers\Enums\HoldReason;
use App\Agents\Drivers\Enums\RetriedAction;
use App\Agents\Drivers\Enums\RetryOutcome;
use App\Agents\Drivers\Exceptions\WorkerReportFailed;
use App\Agents\Drivers\Work\DriverRestartSignal;
use App\Agents\Drivers\Work\DriverWork;
use App\Agents\Drivers\Work\DriverWorkers;
use App\Agents\Drivers\Work\WorkerReportRetries;
use App\Bus\Contracts\CommandHandler;
use App\Exceptions\DriverRequestRefused;
use App\Exceptions\WorkerFenced;
use App\Hosts\Enums\HostProcessPurpose;
use App\Hosts\Protocol\HostInstructionType;
use App\Models\Drivers\RetryAttempt;
use App\Models\Hosts\HostInstruction;
use App\Processes\Enums\RuntimeActivity;
use App\Time\Contracts\ServerClock;
use App\Time\Contracts\Sleeper;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Exceptions;
use RuntimeException;
use Tests\Support\Agents\OpensLedgerRuntimes;
use Tests\Support\Drivers\MockProcessDriver;
use Tests\Support\Drivers\TurnOpeningProcessDriver;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\FakeMonotonicClock;
use Tests\Support\FakeSleeper;
use Tests\Support\Hosts\TestEnrolledHost;
use Tests\Support\Hosts\TestHostInstruction;
use Tests\Support\Hosts\TestHostProcess;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;
use Throwable;

/**
 * A worker drives its process from what arrives on its feed: output, an answer to one of its instructions and its runtime's
 * requests, each without polling; a replaced worker is fenced and ends, and a restart ends a worker between steps.
 */
#[TestsMachinery(DriverWorkers::class)]
final class DriverWorkersTest extends TestCase
{
    use OpensLedgerRuntimes;
    use RefreshHookDatabase;

    private const int WAIT_MS = 200;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal
            ->driveProcessesWith(HostProcessPurpose::Probe, MockProcessDriver::class)
            ->enrollHost('Mac', [base_path()])
            ->host('Mac', fn (TestEnrolledHost $mac) => $mac->openProcess('shell'));
    }

    public function test_a_replaced_worker_is_fenced_and_the_one_after_it_pastes_no_second_time(): void
    {
        $first = $this->journal->service(DriverWorkers::class)->begin($this->journal->hostProcessCalled('shell')->id);
        $this->journal->hostProcess('shell', fn (TestHostProcess $shell) => $shell->print('> '));
        $firstGoesOn = $this->journal->service(DriverWorkers::class)->step($first, self::WAIT_MS);

        $second = $this->journal->service(DriverWorkers::class)->begin($this->journal->hostProcessCalled('shell')->id);
        $this->journal->hostProcess('shell', fn (TestHostProcess $shell) => $shell->print('> '));
        $replacedGoesOn = $this->journal->service(DriverWorkers::class)->step($first, self::WAIT_MS);
        $secondGoesOn = $this->journal->service(DriverWorkers::class)->step($second, self::WAIT_MS);

        $this->journal->assertResult(
            [true, false, true, 1],
            [$firstGoesOn, $replacedGoesOn, $secondGoesOn, $this->instructionsOf(HostInstructionType::WriteKeys)],
        );
    }

    public function test_a_later_worker_of_a_probe_reads_what_it_printed_before_that_worker_began(): void
    {
        $this->journal->service(DriverWorkers::class)->begin($this->journal->hostProcessCalled('shell')->id);
        $this->journal->hostProcess('shell', fn (TestHostProcess $shell) => $shell->print('> '));

        $second = $this->journal->service(DriverWorkers::class)->begin($this->journal->hostProcessCalled('shell')->id);
        $this->journal->service(DriverWorkers::class)->step($second, self::WAIT_MS);

        $this->journal->assertResult(1, $this->instructionsOf(HostInstructionType::WriteKeys));
    }

    public function test_an_answer_to_its_instruction_wakes_the_worker(): void
    {
        $work = $this->journal->service(DriverWorkers::class)->begin($this->journal->hostProcessCalled('shell')->id);
        [, $snapshot, $stream] = $this->journal->hostInstructionsOf('shell');

        $this->journal->hostInstruction($snapshot, fn (TestHostInstruction $instruction) => $instruction->answer());
        $this->journal->service(DriverWorkers::class)->step($work, self::WAIT_MS);

        $this->journal->assertResult(
            [[
                'frames_per_second' => 4,
                'raw' => false,
            ], ['signal' => 'SIGUSR2']],
            [$this->journal->payloadOf($stream), $this->journal->payloadOf($this->lastInstruction())],
        );
    }

    public function test_a_restart_ends_the_worker_between_steps(): void
    {
        $work = $this->journal->service(DriverWorkers::class)->begin($this->journal->hostProcessCalled('shell')->id);

        $this->journal->service(DriverRestartSignal::class)->ask($this->journal->service(ServerClock::class)->now());

        $this->journal->assertResult(false, $this->journal->service(DriverWorkers::class)->step($work, self::WAIT_MS));
    }

    public function test_a_report_that_fails_twice_goes_on_after_five_then_ten_seconds_renewing_its_lease(): void
    {
        $clock = $this->fakeSleep();
        $work = $this->journal->service(DriverWorkers::class)->begin($this->journal->hostProcessCalled('shell')->id);
        $sends = 0;
        $renewals = 0;

        $answer = $this->journal->service(WorkerReportRetries::class)->run(
            $work,
            $this->activityReport(),
            function () use (&$sends): string {
                if (++$sends < 3) {
                    throw new RuntimeException('The activity report did not commit.');
                }

                return 'sent';
            },
            function () use (&$renewals): void {
                $renewals++;
            },
        );

        $this->journal->assertResult(
            ['sent', 3, 15_000_000_000, 6],
            [$answer, $sends, $clock->nanoseconds(), $renewals],
        );
    }

    public function test_a_report_that_fails_four_times_gives_up(): void
    {
        $this->fakeSleep();
        $work = $this->journal->service(DriverWorkers::class)->begin($this->journal->hostProcessCalled('shell')->id);
        $sends = 0;

        $this->assertThrows(function () use ($work, &$sends): void {
            $this->journal->service(WorkerReportRetries::class)->run(
                $work,
                $this->activityReport(),
                function () use (&$sends): never {
                    $sends++;

                    throw new RuntimeException('The activity report did not commit.');
                },
                fn () => null,
            );
        }, WorkerReportFailed::class);
        $this->assertSame(4, $sends);
    }

    public function test_a_lease_lost_during_the_wait_stops_the_retries(): void
    {
        $this->fakeSleep();
        $work = $this->journal->service(DriverWorkers::class)->begin($this->journal->hostProcessCalled('shell')->id);
        $sends = 0;

        $this->assertThrows(function () use ($work, &$sends): void {
            $this->journal->service(WorkerReportRetries::class)->run(
                $work,
                $this->activityReport(),
                function () use (&$sends): never {
                    $sends++;

                    throw new RuntimeException('The activity report did not commit.');
                },
                fn () => throw WorkerFenced::forProcess($work->processId, $work->generation, $work->generation + 1),
            );
        }, WorkerFenced::class);
        $this->assertSame(1, $sends);
        $row = RetryAttempt::query()->where('host_process_id', $work->processId)->sole();
        $this->assertSame([RetryOutcome::Cancelled, 'lease lost'], [$row->outcome, $row->evidence]);
    }

    public function test_a_retry_whose_recording_fails_is_still_sent_again(): void
    {
        $this->fakeSleep();
        Exceptions::fake();
        $work = $this->journal->service(DriverWorkers::class)->begin($this->journal->hostProcessCalled('shell')->id);
        $unrecorded = new DriverWork(
            'missing-process',
            $work->generation,
            $work->driver,
            CarbonImmutable::now(),
            [],
            0,
        );
        $sends = 0;

        $answer = $this->journal->service(WorkerReportRetries::class)->run(
            $unrecorded,
            $this->activityReport(),
            function () use (&$sends): string {
                if (++$sends < 2) {
                    throw new RuntimeException('The activity report did not commit.');
                }

                return 'sent';
            },
            fn () => null,
        );

        // The lookup of the missing process failed while recording; the report was still sent again.
        $this->assertSame(['sent', 2], [$answer, $sends]);
        $this->assertFalse(RetryAttempt::query()->where('host_process_id', 'missing-process')->exists());
    }

    public function test_a_failed_report_of_a_process_with_no_runtime_is_kept_as_its_process_row(): void
    {
        $this->fakeSleep();
        $process = $this->journal->hostProcessCalled('shell');
        $work = $this->journal->service(DriverWorkers::class)->begin($process->id);
        $sends = 0;

        $this->journal->service(WorkerReportRetries::class)->run(
            $work,
            $this->activityReport(),
            function () use (&$sends): string {
                if (++$sends < 2) {
                    throw new RuntimeException('The activity report did not commit.');
                }

                return 'sent';
            },
            fn () => null,
        );

        $row = RetryAttempt::query()->where('host_process_id', $process->id)->sole();
        $this->assertSame(
            [null, RetriedAction::WorkerReport, RetryOutcome::Succeeded],
            [$row->agent_runtime_id, $row->action, $row->outcome],
        );
    }

    public function test_four_failed_sends_leave_a_given_up_row(): void
    {
        $this->fakeSleep();
        $process = $this->journal->hostProcessCalled('shell');
        $work = $this->journal->service(DriverWorkers::class)->begin($process->id);

        $this->assertThrows(fn () => $this->journal->service(WorkerReportRetries::class)->run(
            $work,
            $this->activityReport(),
            fn () => throw new RuntimeException('The activity report did not commit.'),
            fn () => null,
        ), WorkerReportFailed::class);

        $rows = RetryAttempt::query()->where('host_process_id', $process->id)->orderBy('retry')->limit(4)->get();
        $this->assertSame(
            [RetryOutcome::Failed, RetryOutcome::Failed, RetryOutcome::GaveUp],
            $rows->pluck('outcome')->all(),
        );
        $this->assertSame('activity report for runtime runtime failed: '.RuntimeException::class, $rows[0]->failure);
    }

    public function test_a_next_open_that_throws_leaves_a_continue_retry_and_the_worker_goes_on(): void
    {
        Exceptions::fake();
        [, $opened] = $this->openRuntime();
        $this->failNextOpens(new RuntimeException('The turn open did not commit.'));
        $this->journal->driveProcessesWith(HostProcessPurpose::Probe, TurnOpeningProcessDriver::class);
        $work = $this->journal->service(DriverWorkers::class)->begin($this->journal->hostProcessCalled('shell')->id);
        $signals = $this->instructionsOf(HostInstructionType::Signal);

        $this->journal->hostProcess('shell', fn (TestHostProcess $shell) => $shell->print('> '));
        $this->journal->service(DriverWorkers::class)->step($work, self::WAIT_MS);

        $retry = RetryAttempt::query()->where('agent_runtime_id', $opened->runtimeId)->sole();
        $this->assertSame([RetriedAction::Continue, 1, null], [$retry->action, $retry->retry, $retry->outcome]);
        $this->assertSame($signals + 1, $this->instructionsOf(HostInstructionType::Signal));
        Exceptions::assertReported(RuntimeException::class);
    }

    public function test_a_refused_next_open_records_no_retry(): void
    {
        [, $opened] = $this->openRuntime();
        $this->failNextOpens(DriverRequestRefused::notRetriable('request', 'applied'));
        $this->journal->driveProcessesWith(HostProcessPurpose::Probe, TurnOpeningProcessDriver::class);
        $work = $this->journal->service(DriverWorkers::class)->begin($this->journal->hostProcessCalled('shell')->id);
        $this->journal->hostProcess('shell', fn (TestHostProcess $shell) => $shell->print('> '));

        $this->assertThrows(
            fn () => $this->journal->service(DriverWorkers::class)->step($work, self::WAIT_MS),
            DriverRequestRefused::class,
        );
        $this->assertFalse(RetryAttempt::query()->where('agent_runtime_id', $opened->runtimeId)->exists());
    }

    /**
     * Makes every open of a headless turn fail with the failure given.
     */
    private function failNextOpens(Throwable $failure): void
    {
        $this->app->instance(OpenHeadlessTurnHandler::class, new class($failure) implements CommandHandler
        {
            public function __construct(private Throwable $failure) {}

            public function handle(OpenHeadlessTurnCommand $command): never
            {
                throw $this->failure;
            }
        });
    }

    private function fakeSleep(): FakeMonotonicClock
    {
        $clock = new FakeMonotonicClock();
        $this->app->instance(Sleeper::class, new FakeSleeper($clock));

        return $clock;
    }

    private function activityReport(): NotifyRuntimeActivityCommand
    {
        return new NotifyRuntimeActivityCommand('host', 'runtime', RuntimeActivity::Idle, HoldReason::None, 1);
    }

    private function instructionsOf(HostInstructionType $type): int
    {
        return count(array_filter($this->journal->hostInstructionsOf('shell'), fn (HostInstruction $instruction) => $instruction
            ->type === $type));
    }

    private function lastInstruction(): HostInstruction
    {
        $instructions = $this->journal->hostInstructionsOf('shell');

        return $instructions[array_key_last($instructions)];
    }
}
