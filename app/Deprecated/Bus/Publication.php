<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\Contracts\ChildOperation;
use App\Deprecated\Bus\Contracts\CommittedListenerFailureReporter;
use App\Deprecated\Bus\Contracts\Events\FactStaging;
use App\Deprecated\Bus\Exceptions\CommittedFactListenerFailed;
use App\Deprecated\Bus\Jobs\DeliverPendingFact;
use App\Deprecated\States\Contracts\Events\Event;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Throwable;
use App\Deprecated\Bus\CommandNesting;
use App\Deprecated\Bus\RequestKey;
use App\Deprecated\Bus\EventUnit;

/**
 * Releases the facts of committed event units once no command of the request runs, each once and in order. A
 * listener's failure never rolls back the producer or stops the facts after it; once all are out, each is reported.
 *
 * @deprecated
 */
final class Publication
{
    /**
     * @var list<EventUnit>
     */
    private array $committed = [];

    /**
     * @var list<CommittedFactListenerFailed>
     */
    private array $failures = [];

    private bool $isReleasing = false;

    public function __construct(
        private readonly CommandNesting $nesting,
        private readonly FactStaging $staging,
        private readonly CommittedListenerFailureReporter $failed,
        private readonly Dispatcher $jobs,
        private readonly RequestKey $key,
    ) {}

    /**
     * Takes a unit whose batch is ready, and releases it at once when no command runs.
     */
    public function takeCommitted(EventUnit $unit): void
    {
        $this->committed[] = $unit;

        if ($this->nesting->isEmpty()) {
            $this->release();
        }
    }

    /**
     * Releases every committed unit's facts, oldest unit first; a listener that failed is handed on once all ran. A
     * release asked for while one runs returns at once: the running one also takes the units committed meanwhile.
     */
    public function release(): void
    {
        if ($this->isReleasing()) {
            return;
        }

        $this->isReleasing = true;

        try {
            // The request's key belongs to the write that ran; the listeners it set off write under none.
            $this->key->withoutKey($this->releaseCommitted(...));
        } finally {
            $this->isReleasing = false;
        }

        $failures = $this->failures;
        $this->failures = [];

        foreach ($failures as $failure) {
            $this->handOn($failure);
        }
    }

    private function releaseCommitted(): void
    {
        while ($this->committed !== []) {
            $unit = array_shift($this->committed);

            foreach ($unit->stagedBatch() as $occurrence) {
                $this->deliver($occurrence->event, $occurrence->staged);
            }

            foreach ($unit->takeDeferredWork() as $work) {
                $this->runDeferred($work);
            }

            $this->handOverDeliveries($unit);
        }
    }

    /**
     * Takes the failure of one listener: during a release it waits until every fact was handed out, so the listeners
     * and facts after it still run; outside one it is handed on at once.
     */
    public function fail(CommittedFactListenerFailed $failure): void
    {
        if (! $this->isReleasing()) {
            $this->handOn($failure);

            return;
        }

        $this->failures[] = $failure;
    }

    /**
     * Hands one failure to the sink. A sink that fails itself is written to PHP's own log with the failure it held,
     * since Laravel's handler and logger may be what failed, and the failures after it are still handed on.
     */
    private function handOn(CommittedFactListenerFailed $failure): void
    {
        try {
            $this->failed->take($failure);
        } catch (Throwable $sinkFailure) {
            error_log("A committed listener failure could not be reported: {$failure->getMessage()}");
            error_log('The report failed with '.$sinkFailure::class.": {$sinkFailure->getMessage()}");
        }
    }

    private function deliver(Event $event, object|null $staged = null): void
    {
        try {
            $this->staging->deliver($event, $staged);
        } catch (CommittedFactListenerFailed $failure) {
            $this->failures[] = $failure;
        } catch (Throwable $failure) {
            $this->failures[] = CommittedFactListenerFailed::for($event::class, $failure);
        }
    }

    /**
     * Sends the unit's durable deliveries on to be handed over; one that is not stays written for the due scan.
     */
    private function handOverDeliveries(EventUnit $unit): void
    {
        $written = $unit->takePendingDeliveries();

        if (! $this->hasWritten($written)) {
            return;
        }

        try {
            $this->jobs->dispatch(new DeliverPendingFact($written));
        } catch (Throwable $failure) {
            report($failure);
        }
    }

    private function runDeferred(ChildOperation|ShouldQueue $work): void
    {
        try {
            if ($this->isChildOperation($work)) {
                $work->execute();

                return;
            }

            $this->jobs->dispatch($work);
        } catch (Throwable $failure) {
            report($failure);
        }
    }

    /** @phpstan-assert-if-true ChildOperation $work */
    private function isChildOperation(
        ChildOperation|ShouldQueue $work,
    ): bool {
        return $work instanceof ChildOperation;
    }

    /** @phpstan-assert-if-true !array{} $written */
    private function hasWritten(mixed $written): bool
    {
        return $written !== [];
    }

    private function isReleasing(): bool
    {
        return (bool) ($this->isReleasing);
    }
}
