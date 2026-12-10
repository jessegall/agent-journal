<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\Contracts\ChildOperation;
use App\Deprecated\Bus\Contracts\Events\FactStaging;
use App\Deprecated\Bus\Contracts\Events\RepliedAtOnce;
use App\Deprecated\Bus\Exceptions\EventUnitRefused;
use App\Deprecated\Models\Support\Contracts\EventSource;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Throwable;
use App\Deprecated\Bus\PendingFactWriter;
use App\Deprecated\Bus\EventOccurrence;

/**
 * The facts one physical transaction's saves raised, in save order. Each save opens a slot for its row and closes the
 * slot before it, so only the row saved last is held; a closed slot keeps only its immutable facts, each with the
 * chain of facts whose transaction listeners raised it. Drained facts wait in the public batch for release.
 *
 * @deprecated
 */
final class EventUnit
{
    private EventSource|null $open = null;

    /**
     * What stages each fact's delivery context as its slot is closed, while its command's admission is open.
     */
    private FactStaging|null $staging;

    /**
     * The command depth the open slot was opened at.
     */
    private int $openDepth = 0;

    /**
     * One entry for each command running one level deeper than the unit's owner, so its count is the depth now.
     *
     * @var list<true>
     */
    private array $levels = [];

    /**
     * The facts held back from the listener run until their operation ends, by the command depth whose scope holds them.
     *
     * @var array<int, list<EventOccurrence>>
     */
    private array $held = [];

    /**
     * @var list<EventOccurrence>
     */
    private array $pending = [];

    /**
     * @var list<EventOccurrence>
     */
    private array $batch = [];

    /**
     * @var list<ChildOperation|ShouldQueue>
     */
    private array $deferredWork = [];

    /**
     * @var array<string, Model>
     */
    private array $insertedRecords = [];

    /** @var array<string, Model> */
    private array $deletedRecords = [];

    /**
     * The chain of facts whose transaction listeners run now, which the facts they raise extend.
     *
     * @var list<string>
     */
    private array $cause = [];

    private bool $isTakingFacts = false;

    private bool $hasFailed = false;

    private bool $isReady = false;

    public function __construct(
        FactStaging|null $staging = null,
        private readonly PendingFactWriter|null $pendingFacts = null,
    ) {
        $this->staging = $staging;
    }

    /**
     * Seals the slot before it and opens one for the row; facts the row held from before this unit are dropped.
     */
    public function openSlot(Model&EventSource $model): void
    {
        $this->closeSlot();
        $model->takeRaisedEvents();
        $this->open = $model;
        $this->openDepth = count($this->levels);
    }

    public function recordInsert(Model $model): void
    {
        $this->insertedRecords[self::recordKey($model)] = $model;
    }

    public function recordSave(Model&EventSource $model): void
    {
        $key = self::recordKey($model);

        if ($this->hasInsertedRecord($key)) {
            $this->insertedRecords[$key] = $model;
        }

        $this->openSlot($model);
    }

    public function recordDelete(Model&EventSource $model): void
    {
        $this->deletedRecords[self::recordKey($model)] = $model;
        $this->openSlot($model);
    }

    /** @return array<string, Model> */
    public function createdRecords(): array
    {
        return array_diff_key($this->insertedRecords, $this->deletedRecords);
    }

    /** @return array<string, Model> */
    public function deletedRecords(): array
    {
        return $this->deletedRecords;
    }

    private static function recordKey(Model $model): string
    {
        return $model->getMorphClass().':'.$model->getKey();
    }

    public function inserted(RecordIdentity $record): bool
    {
        return isset($this->insertedRecords[$record->reference()]);
    }

    /**
     * Moves the open slot's facts to the pending ones and lets go of its row.
     */
    public function closeSlot(): void
    {
        if ($this->open === null) {
            return;
        }

        foreach ($this->open->takeRaisedEvents() as $event) {
            $occurrence = new EventOccurrence($event, $this->cause, $this->staging?->stage($event));
            $this->pendingFacts?->record($event);

            if ($this->holdsCurrentLevel()) {
                $this->held[$this->openDepth][] = $occurrence;
            } else {
                $this->pending[] = $occurrence;
            }
        }

        $this->open = null;
    }

    /**
     * Puts a fact with no row to raise on in the queue at this point, after the facts the saves before it raised.
     */
    /**
     * Delivers a fact its listeners answer at once, outside the unit's ordered stream.
     */
    public function deliverAtOnce(RepliedAtOnce $event): void
    {
        $this->staging?->deliver($event, null);
    }

    public function stage(Event $event): void
    {
        $this->closeSlot();
        $this->pending[] = new EventOccurrence($event, $this->cause, $this->staging?->stage($event));
        $this->pendingFacts?->record($event);
    }

    /**
     * Runs a command's work one level deeper, so its saves are not held by a scope of the level around it.
     *
     * @template TResult
     *
     * @param  callable(): TResult  $work
     * @return TResult
     */
    public function runNested(callable $work): mixed
    {
        $this->levels[] = true;

        try {
            return $work();
        } finally {
            array_pop($this->levels);
        }
    }

    /**
     * Holds the facts this level's saves raise while the work runs: a listener run inside it, a nested scope or a nested
     * command never releases them. They join the end of the queue when the work returns and are dropped when it
     * throws; a scope already holding this level adds nothing.
     *
     * @template TResult
     *
     * @param  callable(): TResult  $work
     * @return TResult
     */
    public function hold(callable $work): mixed
    {
        $level = count($this->levels);

        if ($this->holdsLevel($level)) {
            return $work();
        }

        $this->held[$level] = [];

        try {
            $result = $work();
            $this->closeSlot();
            array_push($this->pending, ...$this->held[$level]);

            return $result;
        } finally {
            $this->closeSlot();
            unset($this->held[$level]);
        }
    }

    /**
     * Whether a fact of a closed slot waits for the listener run.
     */
    public function hasPending(): bool
    {
        return $this->pending !== [];
    }

    /**
     * The oldest pending fact, taken off the queue.
     *
     * @throws EventUnitRefused
     */
    public function takePending(): EventOccurrence
    {
        return array_shift($this->pending) ?? throw EventUnitRefused::nothingPending();
    }

    /**
     * Runs the work with the fact's chain as the cause of what its listeners raise, and adds the fact to the batch.
     *
     * @param  callable(): void  $work
     */
    public function takeFact(EventOccurrence $occurrence, callable $work): void
    {
        $this->cause = $occurrence->chainWithItself();

        try {
            $work();
            $this->closeSlot();
        } finally {
            $this->cause = [];
        }

        $this->batch[] = $occurrence;
    }

    /**
     * Holds the pump for the work, so a call made while it already runs returns at once.
     *
     * @param  callable(): void  $work
     */
    public function runUnlessTakingFacts(callable $work): void
    {
        if ($this->isTakingFacts()) {
            return;
        }

        $this->isTakingFacts = true;

        try {
            $work();
        } catch (Throwable $failure) {
            $this->hasFailed = true;

            throw $failure;
        } finally {
            $this->isTakingFacts = false;
        }
    }

    /**
     * The taken facts in their order, waiting for release after the commit.
     *
     * @return list<Event>
     */
    public function batch(): array
    {
        return array_map(fn (EventOccurrence $occurrence) => $occurrence->event, $this->batch);
    }

    /**
     * The taken facts in their order, each with the delivery context staged for it.
     *
     * @return list<EventOccurrence>
     */
    public function stagedBatch(): array
    {
        return $this->batch;
    }

    public function defer(ChildOperation|ShouldQueue $work): void
    {
        $this->deferredWork[] = $work;
    }

    /**
     * @return list<ChildOperation|ShouldQueue>
     */
    public function takeDeferredWork(): array
    {
        $work = $this->deferredWork;
        $this->deferredWork = [];

        return $work;
    }

    /**
     * The durable deliveries this unit's transaction wrote, for its commit to hand over.
     *
     * @return list<string>
     */
    public function takePendingDeliveries(): array
    {
        if ($this->pendingFacts === null) {
            return [];
        }

        return $this->pendingFacts->takeWritten();
    }

    public function hasFailed(): bool
    {
        return $this->hasFailed;
    }

    /**
     * Marks the unit failed: a failure crossed a command of its transaction, so it may not commit.
     */
    public function markFailed(): void
    {
        $this->hasFailed = true;
    }

    /**
     * Marks the batch ready for release after the known commit, once.
     *
     * @throws EventUnitRefused
     */
    public function markReady(): void
    {
        if ($this->isReady()) {
            throw EventUnitRefused::readyTwice();
        }

        $this->isReady = true;
    }

    public function isReady(): bool
    {
        return $this->isReady;
    }

    /**
     * Drops every fact after a rollback: the batch, the pending ones and those the open slot's row still holds.
     */
    public function erase(): void
    {
        $this->open?->takeRaisedEvents();
        $this->open = null;
        $this->pending = [];
        $this->held = [];
        $this->batch = [];
        $this->deferredWork = [];
        $this->insertedRecords = [];
        $this->deletedRecords = [];
    }

    private function hasInsertedRecord(string $key): bool
    {
        return isset($this->insertedRecords[$key]);
    }

    private function holdsCurrentLevel(): bool
    {
        return array_key_exists($this->openDepth, $this->held);
    }

    private function holdsLevel(int $level): bool
    {
        return array_key_exists($level, $this->held);
    }

    private function isTakingFacts(): bool
    {
        return (bool) ($this->isTakingFacts);
    }
}
