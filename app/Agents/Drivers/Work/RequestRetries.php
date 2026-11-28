<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Work;

use App\Agents\Drivers\Contracts\DriverCatalogue;
use App\Agents\Drivers\Enums\DriverOperation;
use App\Agents\Drivers\Enums\HostWakeRefusal;
use App\Agents\Drivers\Enums\RequestOutcome;
use App\Agents\Drivers\Enums\RetriedAction;
use App\Agents\Drivers\Enums\RetryOutcome;
use App\Models\Agents\AgentRuntime;
use App\Models\Drivers\DriverRequest;
use App\Models\Drivers\RetryAttempt;
use App\Models\Hosts\HostInstruction;
use App\Support\StackTransaction;
use App\Time\Contracts\ServerClock;
use App\Values\RetrySchedule;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Throwable;

final readonly class RequestRetries
{
    private const int SWEEP_LIMIT = 100;

    private const string RUNTIME_STOPPED = 'The runtime is held or ended, so its retry no longer runs.';

    public function __construct(
        private ServerClock $clock,
        private StackTransaction $transaction,
        private ExceptionHandler $exceptions,
        private DriverCatalogue $drivers,
        private RuntimeWorkers $workers,
    ) {}

    public function retryIfSafe(DriverRequest $request, string $failure, string|null $processId = null): bool
    {
        if (! $request->canRetrySafely()) {
            return false;
        }

        // The pending row of the failing version is the retry that made it; with none, a new series starts.
        $previous = RetryAttempt::findForVersion($request);
        $retry = $previous->retry ?? 0;

        if ($previous !== null && RetrySchedule::isLast($retry)) {
            $previous->settle(RetryOutcome::GaveUp, $failure);

            return false;
        }

        if ($previous !== null && ! $previous->settle(RetryOutcome::Failed, $failure)) {
            return false;
        }

        $action = $request->operation === DriverOperation::Wake ? RetriedAction::Wake : RetriedAction::TurnOpen;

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

    public function finishWithoutRetry(DriverRequest $request, string $failure): void
    {
        if ($request->progress->isFinal()) {
            RetryAttempt::findForVersion($request)?->settle(RetryOutcome::Failed, $failure);
        }
    }

    /**
     * Runs one retry row once: it claims the row when it is due and its request still waits at the version the row
     * made, then continues the runtime. The queue's own redelivery is not a policy retry: a second delivery finds the
     * row already run and does nothing.
     */
    public function runDue(string $attemptId): void
    {
        $now = $this->clock->now();

        $request = $this->transaction->run(function () use ($attemptId, $now): DriverRequest|null {
            $attempt = RetryAttempt::query()->findOrFail($attemptId);
            $request = DriverRequest::query()->withRuntime()->offeredAgainBy($now)
                ->whereKey($attempt->driver_request_id)->first();

            if ($request === null || $request->attempt_version !== $attempt->attempt_version) {
                return null;
            }

            return $attempt->claimDue($now) ? $request : null;
        });

        if ($request !== null) {
            $this->continue($request);
        }
    }

    public function settleExpiredOpen(HostInstruction $instruction): void
    {
        if ($instruction->driver_request_id === null || ! $instruction->hasExpired()) {
            return;
        }

        $request = DriverRequest::findLockedById($instruction->driver_request_id);

        if (! $request->operation->opensTurn() || $request->progress->isFinal() || ! $instruction->isForAttemptOf($request)) {
            return;
        }

        if ($instruction->hasBeenClaimed()) {
            $request->markUncertain();
            $this->finishWithoutRetry($request, 'The host claimed the open order before it expired.');

            return;
        }

        $request->markUnavailable(RequestOutcome::EntryUnavailable);
        $request->recordRefusal(HostWakeRefusal::ContainerUnavailable, true);
        $this->retryIfSafe($request, 'The open order expired before its host claimed it.', $instruction->host_process_id);
    }

    /**
     * Runs the due retries the jobs did not, the oldest of each runtime: a held or ended runtime has its waiting
     * retries cancelled instead, and each row runs apart, so one that throws is reported and the rest go on. With a
     * queue worker a retry runs at its time; without one, within the scheduler's thirty seconds of it.
     */
    public function sweep(): void
    {
        $now = $this->clock->now();
        $actions = [RetriedAction::Wake, RetriedAction::TurnOpen, RetriedAction::Continue];

        foreach (RetryAttempt::findFirstDueOfRuntimes($now, $actions, self::SWEEP_LIMIT) as $attempt) {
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

        if (! $runtime->isHeldFromWork() && ! $runtime->hasEnded()) {
            $this->runDue($attempt->id);

            return;
        }

        $this->transaction->run(function () use ($runtime): void {
            foreach (RetryAttempt::findPendingOfRuntime($runtime->id) as $pending) {
                $pending->settle(RetryOutcome::Cancelled, self::RUNTIME_STOPPED);
            }
        });
    }

    private function continue(DriverRequest $request): void
    {
        $runtime = $request->runtime;

        if ($runtime === null) {
            return;
        }

        $this->drivers->forRuntime($runtime)->continueAgent($runtime);
        $this->workers->wake($runtime);
    }
}
