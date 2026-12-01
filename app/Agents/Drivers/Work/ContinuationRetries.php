<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Work;

use App\Agents\Drivers\Contracts\AgentRuntimeContinuer;
use App\Agents\Drivers\Enums\RetriedAction;
use App\Agents\Drivers\Enums\RetryOutcome;
use App\Bus\Contracts\FailedListenerFollowUp;
use App\Bus\Exceptions\CommittedFactListenerFailed;
use App\Models\Drivers\RetryAttempt;
use App\Reflection\Contracts\ReflectorFactory;
use App\Support\StackTransaction;
use App\Time\Contracts\ServerClock;
use App\Values\RetrySchedule;
use Illuminate\Contracts\Container\Container;

/**
 * Retries the continuation of an agent runtime whose continuing listener failed: a Continue row of that runtime waits
 * its turn, and running it continues the runtime from the state of that moment. No event is kept and no listener is
 * called again, so a listener's domain gate is never passed by.
 */
final readonly class ContinuationRetries implements FailedListenerFollowUp
{
    public function __construct(
        private StackTransaction $transaction,
        private ServerClock $clock,
        private Container $container,
        private ReflectorFactory $reflectors,
    ) {}

    public function follow(CommittedFactListenerFailed $failure): void
    {
        $run = $failure->run;

        // Only a listener class can continue a runtime; a closure is named by its place and has no class.
        if ($run === null || $this->reflectors->find($run->listenerClass())->isEmpty()) {
            return;
        }

        $listener = $this->container->make($run->listenerClass());

        if (! $listener instanceof AgentRuntimeContinuer) {
            return;
        }

        $runtimeId = $listener->runtimeOf($run->event);

        // A fact with no runtime has nothing to continue: its failure stays as reported.
        if ($runtimeId !== null) {
            $this->continueSeries($runtimeId, $failure->cause::class);
        }
    }

    /**
     * Schedules the next Continue retry of the runtime after a failed continuation: the run row of its series fails
     * and retry n+1 waits, a series starts at retry 1, or the series gives up after its last retry. A retry already
     * waiting covers the failure, since running it continues the runtime whole.
     */
    public function continueSeries(string $runtimeId, string $failure): void
    {
        $this->transaction->run(function () use ($runtimeId, $failure): void {
            if (RetryAttempt::hasWaitingContinueOf($runtimeId)) {
                return;
            }

            $previous = RetryAttempt::findRunContinueOf($runtimeId);
            $retry = $previous->retry ?? 0;

            if ($previous !== null && RetrySchedule::isLast($retry)) {
                $previous->settle(RetryOutcome::Abandoned, $failure);

                return;
            }

            if ($previous !== null && ! $previous->settle(RetryOutcome::Failed, $failure)) {
                return;
            }

            RetryAttempt::create($runtimeId, RetriedAction::Continue, $retry + 1, $failure, $this->clock->now());
        });
    }
}
