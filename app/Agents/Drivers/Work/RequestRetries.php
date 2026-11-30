<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Work;

use App\Agents\Drivers\Contracts\DriverCatalogue;
use App\Agents\Drivers\Enums\HostTurnRefusal;
use App\Agents\Drivers\Enums\RequestOutcome;
use App\Agents\Drivers\Enums\RequestProgress;
use App\Agents\Drivers\Enums\RetriedAction;
use App\Agents\Drivers\Enums\RetryOutcome;
use App\Models\Agents\AgentRuntime;
use App\Models\Drivers\DriverRequest;
use App\Models\Drivers\RetryAttempt;
use App\Models\Hosts\HostInstruction;
use App\Sessions\InitialTurnRequestSettlement;
use App\Sessions\StopHolds;
use App\Support\StackTransaction;
use App\Time\Contracts\ServerClock;
use App\Values\RetrySchedule;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Throwable;

final readonly class RequestRetries
{
    private const int CLEANUP_LIMIT = 100;

    private const string CLAIMED_OPEN_EXPIRED = 'The host claimed the open order before it expired.';

    private const string EXPIRED_OPEN = 'The open order expired before its host claimed it.';

    private const string RUNTIME_STOPPED = 'The runtime is held or ended, so its retry no longer runs.';

    public function __construct(
        private ServerClock $clock,
        private StackTransaction $transaction,
        private ExceptionHandler $exceptions,
        private DriverCatalogue $drivers,
        private RuntimeWorkerNotifier $workers,
        private InitialTurnRequestSettlement $initialTurnRequests,
        private ContinuationRetries $continuations,
        private StopHolds $stopHolds,
    ) {}

    /**
     * Schedules the next retry of the request's series for the action its caller names, when nothing ran; false when
     * the request cannot be retried safely or its series is spent.
     */
    public function retryIfSafe(
        DriverRequest $request,
        RetriedAction $action,
        string $failure,
        string|null $processId = null,
    ): bool {
        if (! $request->canRetrySafely()) {
            return false;
        }

        // The pending row of the failing version is the retry that made it; with none, a new series starts.
        $previous = RetryAttempt::findForVersion($request);
        $retry = $previous->retry ?? 0;

        if ($previous !== null && RetrySchedule::isLast($retry)) {
            $previous->settle(RetryOutcome::Abandoned, $failure);

            return false;
        }

        if ($previous !== null && ! $previous->settle(RetryOutcome::Failed, $failure)) {
            return false;
        }

        $attempt = RetryAttempt::create(
            $request->agent_runtime_id,
            $action,
            $retry + 1,
            $failure,
            $this->clock->now(),
            $request->id,
            $request->attempt_version + 1,
            $processId,
        );

        $request->retryAfter($attempt->retry_at);

        return true;
    }

    /**
     * Ends the waiting series of a request that finished with no retry: its pending row of this version takes the
     * outcome given, refused when a refusal that needs attention ended it and failed otherwise; a settled row stays.
     */
    public function finishWithoutRetry(DriverRequest $request, RetryOutcome $outcome, string $failure): void
    {
        // An applied request's retry succeeded: SettleAppliedRequestRetry settles it, never as a failure.
        if ($request->progress->isFinal() && $request->progress !== RequestProgress::Applied) {
            $attempt = RetryAttempt::findForVersion($request);

            if ($attempt !== null) {
                $attempt->settle($outcome, $failure);
            }
        }
    }

    /**
     * The outcome a series ends with when a refusal ended it: refused when the refusal needs someone to look at the
     * runtime, failed otherwise.
     */
    public static function outcomeOfRefusal(HostTurnRefusal|null $refusal): RetryOutcome
    {
        if ($refusal?->needsAttention() === true) {
            return RetryOutcome::Refused;
        }

        return RetryOutcome::Failed;
    }

    /**
     * Runs one retry row once, a request's or a runtime's Continue row. The queue's own redelivery is not a policy
     * retry: a second delivery finds the row already run and does nothing.
     */
    public function runDue(string $attemptId): void
    {
        if (RetryAttempt::query()->findOrFail($attemptId)->action === RetriedAction::Continue) {
            $this->runContinue($attemptId);

            return;
        }

        $now = $this->clock->now();

        // A request's row runs only while its request still waits at the version the row made.
        $request = $this->transaction->run(function () use ($attemptId, $now): DriverRequest|null {
            $attempt = RetryAttempt::query()->findOrFail($attemptId);

            $request = DriverRequest::query()->withRuntime()->offeredAgainBy($now)
                ->whereKey($attempt->driver_request_id)->first();

            if ($request === null || $request->attempt_version !== $attempt->attempt_version) {
                return null;
            }

            if ($attempt->claimDue($now)) {
                return $request;
            }

            return null;
        });

        $runtime = $request?->runtime;

        if ($runtime !== null) {
            $this->continueRuntime($runtime);
        }
    }

    /**
     * Settles the request of an open order the host refused or let expire: unclaimed and expired, nothing ran, so it
     * is retried, and the start is settled once its retries are spent; claimed and then expired, it stays uncertain;
     * any other refusal is the host's answer, and the request ends unavailable with it. It never stays staged.
     */
    public function settleRefusedOpen(HostInstruction $instruction): void
    {
        if ($instruction->driver_request_id === null || $instruction->refusal === null) {
            return;
        }

        $request = DriverRequest::query()->withRuntime()->whereKey($instruction->driver_request_id)->lockForUpdate()
            ->firstOrFail();

        $isOpenOfThisAttempt = $request->operation->opensTurn()
            && ! $request->progress->isFinal()
            && $instruction->isForAttemptOf($request);

        if (! $isOpenOfThisAttempt) {
            return;
        }

        if ($instruction->hasExpired() && $instruction->hasBeenClaimed()) {
            $request->markUncertain();
            $this->finishWithoutRetry($request, RetryOutcome::Failed, self::CLAIMED_OPEN_EXPIRED);

            return;
        }

        $refusal = HostTurnRefusal::ofOpenRefusal($instruction->refusal);
        $outcome = $instruction->hasExpired() ? RequestOutcome::EntryUnavailable : RequestOutcome::Refused;
        $request->markUnavailable($outcome);
        $request->recordRefusal($refusal, true);

        $isRetried = $instruction->hasExpired()
            && $this->retryIfSafe($request, RetriedAction::TurnOpen, self::EXPIRED_OPEN, $instruction->host_process_id);

        if ($isRetried) {
            return;
        }

        if (! $instruction->hasExpired()) {
            $this->finishWithoutRetry($request, self::outcomeOfRefusal($refusal), $refusal->value);
        }

        $runtime = $request->runtime;

        if ($runtime !== null) {
            $this->initialTurnRequests->settleRefusedOpen($request, $runtime, $refusal);
        }
    }

    /**
     * Runs the due retries the jobs did not, the oldest of each runtime: a held or ended runtime has its waiting
     * retries cancelled instead, and each row runs apart, so one that throws is reported and the rest go on. With a
     * queue worker a retry runs at its time; without one, within the scheduler's thirty seconds of it.
     */
    public function cleanup(): void
    {
        $now = $this->clock->now();

        $actions = [
            RetriedAction::RequestTurn,
            RetriedAction::TurnOpen,
            RetriedAction::Continue,
        ];

        foreach (RetryAttempt::findFirstDueOfRuntimes($now, $actions, self::CLEANUP_LIMIT) as $attempt) {
            try {
                $this->runSwept($attempt);
            } catch (Throwable $failure) {
                $this->exceptions->report($failure);
            }
        }
    }

    /**
     * Runs one swept row, or cancels every waiting retry of its runtime when that runtime is held or ended.
     */
    private function runSwept(RetryAttempt $attempt): void
    {
        $runtime = AgentRuntime::query()->findOrFail($attempt->agent_runtime_id);

        $isHeld = $runtime->isHeldFromWork() || $this->stopHolds->holdsSessionOf($runtime);

        if (! $isHeld && ! $runtime->hasEnded()) {
            $this->runDue($attempt->id);

            return;
        }

        $this->transaction->run(function () use ($runtime): void {
            foreach (RetryAttempt::findPendingOfRuntime($runtime->id) as $pending) {
                $pending->settle(RetryOutcome::Cancelled, self::RUNTIME_STOPPED);
            }
        });
    }

    /**
     * Runs a runtime's Continue row: a continuation that returns settles it succeeded, even when nothing needed opening
     * now; one that throws is reported and the series goes on through ContinuationRetries; an ended runtime cancels it.
     */
    private function runContinue(string $attemptId): void
    {
        $now = $this->clock->now();

        $runtime = $this->transaction->run(function () use ($attemptId, $now): AgentRuntime|null {
            $attempt = RetryAttempt::query()->findOrFail($attemptId);
            // A runtime removed since the row was made stopped as surely as one that ended.
            $runtime = AgentRuntime::query()->find($attempt->agent_runtime_id);

            if ($runtime === null || $runtime->hasEnded()) {
                $attempt->settle(RetryOutcome::Cancelled, self::RUNTIME_STOPPED);

                return null;
            }

            if ($attempt->claimDue($now)) {
                return $runtime;
            }

            return null;
        });

        if ($runtime === null) {
            return;
        }

        try {
            $this->continueRuntime($runtime);
        } catch (Throwable $failure) {
            $this->exceptions->report($failure);
            $this->continuations->continueSeries($runtime->id, $failure::class);

            return;
        }

        $this->transaction->run(function () use ($attemptId): void {
            $attempt = RetryAttempt::query()->findOrFail($attemptId);
            $attempt->settle(RetryOutcome::Succeeded);
        });
    }

    /**
     * Continues the runtime and wakes its workers. Running it again is safe: the driver decides again from the state
     * of that moment; a headless turn opens nothing while a turn is live, the start is unproven or no work waits, and
     * a journal terminal opens nothing while a terminal lives.
     */
    private function continueRuntime(AgentRuntime $runtime): void
    {
        $this->drivers->forRuntime($runtime)->continueAgent($runtime);
        $this->workers->wake($runtime);
    }
}
