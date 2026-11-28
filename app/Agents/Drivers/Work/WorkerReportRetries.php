<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Work;

use App\Agents\Drivers\Commands\NotifyRequestProgress\NotifyRequestProgressCommand;
use App\Agents\Drivers\Commands\NotifyRuntimeActivity\NotifyRuntimeActivityCommand;
use App\Agents\Drivers\Enums\RetriedAction;
use App\Agents\Drivers\Enums\RetryOutcome;
use App\Agents\Drivers\Exceptions\WorkerReportFailed;
use App\Bus\Contracts\CommandRefusal;
use App\Exceptions\WorkerFenced;
use App\Models\Drivers\RetryAttempt;
use App\Models\Hosts\HostProcess;
use App\Support\StackTransaction;
use App\Time\Contracts\ServerClock;
use App\Time\Contracts\Sleeper;
use App\Values\RetrySchedule;
use Closure;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Throwable;

/**
 * Retries a driver worker's progress or activity report that failed: a throw out of the command bus means its
 * transaction rolled back, since nothing after the commit throws to the caller, so sending it again is safe and the
 * handlers' replay checks take a repeat once. A fence or a refusal stops the retries; recording a retry never hides
 * the report's own failure. A report that gave up for a live process is sent again by the next worker, since the
 * driver rebuilds its reports from the process's state; one that gave up after the process ended is not recovered,
 * and the gave_up row and the reported exception are its evidence.
 */
final readonly class WorkerReportRetries
{
    private const string LEASE_LOST = 'lease lost';

    public function __construct(
        private StackTransaction $transaction,
        private ServerClock $clock,
        private Sleeper $sleeper,
        private ExceptionHandler $exceptions,
    ) {}

    /**
     * @template T
     *
     * @param  Closure(): T  $send
     * @param  Closure(): void  $renew
     * @return T
     */
    public function run(
        DriverWork $work,
        NotifyRequestProgressCommand|NotifyRuntimeActivityCommand $report,
        Closure $send,
        Closure $renew,
    ): mixed {
        $attempt = null;

        for ($retry = 0; ; $retry++) {
            try {
                $answer = $send();
            } catch (WorkerFenced $fenced) {
                $this->settle($attempt, RetryOutcome::Cancelled, self::LEASE_LOST);

                throw $fenced;
            } catch (CommandRefusal $refusal) {
                $this->settle($attempt, RetryOutcome::Refused, $refusal::class);

                throw $refusal;
            } catch (Throwable $failure) {
                if (RetrySchedule::isLast($retry)) {
                    $this->settle($attempt, RetryOutcome::GaveUp, $failure::class);

                    throw WorkerReportFailed::forProcess($work->processId, $failure);
                }

                $this->settle($attempt, RetryOutcome::Failed, $failure::class);
                $attempt = $this->record($work, $report, $retry + 1, $failure);
                $this->waitBefore($retry + 1, $renew, $attempt);

                continue;
            }

            $this->settle($attempt, RetryOutcome::Succeeded);

            return $answer;
        }
    }

    /**
     * Keeps the retry as a row of the process, and of its runtime when it has one, with the request and its attempt
     * when the report names one; a recording that fails is reported and the retry goes on without its row.
     */
    private function record(
        DriverWork $work,
        NotifyRequestProgressCommand|NotifyRuntimeActivityCommand $report,
        int $retry,
        Throwable $failure,
    ): RetryAttempt|null {
        try {
            $process = HostProcess::query()->whereKey($work->processId)->sole();
            $isProgress = $report instanceof NotifyRequestProgressCommand;

            return $this->transaction->run(fn () => RetryAttempt::create(
                $process->agent_runtime_id,
                RetriedAction::WorkerReport,
                $retry,
                self::failureOf($report, $failure),
                $this->clock->now(),
                $isProgress ? $report->requestId : null,
                $isProgress ? $report->attempt : null,
                $process->id,
            ));
        } catch (Throwable $recordingFailure) {
            $this->exceptions->report($recordingFailure);

            return null;
        }
    }

    /**
     * The failure as the row keeps it: the report and a short reason, never the exception's own message.
     */
    private static function failureOf(
        NotifyRequestProgressCommand|NotifyRuntimeActivityCommand $report,
        Throwable $failure,
    ): string {
        $cause = $failure::class;

        if ($report instanceof NotifyRequestProgressCommand) {
            return "progress report for request {$report->requestId} failed: {$cause}";
        }

        return "activity report for runtime {$report->runtimeId} failed: {$cause}";
    }

    /**
     * Settles the row with the outcome; a settling that fails is reported and the report's own path goes on.
     */
    private function settle(RetryAttempt|null $attempt, RetryOutcome $outcome, string|null $evidence = null): void
    {
        if ($attempt === null) {
            return;
        }

        try {
            $this->transaction->run(fn () => $attempt->settle($outcome, $evidence));
        } catch (Throwable $settlingFailure) {
            $this->exceptions->report($settlingFailure);
        }
    }

    /**
     * Waits before the retry, renewing the worker's lease in slices; a lease lost meanwhile is final: the waiting row
     * is cancelled and the fence goes on, so the next worker takes the process over.
     *
     * @param  Closure(): void  $renew
     */
    private function waitBefore(int $retry, Closure $renew, RetryAttempt|null $attempt): void
    {
        $remainingMs = RetrySchedule::waitBefore($retry) * 1000;

        try {
            while ($remainingMs > 0) {
                $renew();
                $intervalMs = min($remainingMs, DriverWorkers::RENEW_MS);
                $this->sleeper->sleep($intervalMs * 1_000_000);
                $remainingMs -= $intervalMs;
            }
        } catch (WorkerFenced $fenced) {
            $this->settle($attempt, RetryOutcome::Cancelled, self::LEASE_LOST);

            throw $fenced;
        }
    }
}
