<?php

declare(strict_types=1);

namespace App\Assignments\Storage;

use App\Assignments\AssignmentChange;
use App\Assignments\AssignmentOutcome;
use App\Assignments\Contracts\AssignmentStorage as AssignmentStorageContract;
use App\Assignments\Enums\AssignmentOutcomeType;
use App\Assignments\Events\AssignmentsEnded;
use App\Assignments\Exceptions\AssignmentConflict;
use App\Assignments\Exceptions\AssignmentTransactionRequired;
use App\Bus\Results\ResultFrameFactory;
use App\Bus\Transaction;
use App\Records\Models\AssignmentRecord;
use App\Resolvers\Records\AssignmentRecordResolver;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\Assignment;
use App\Support\Assign\AssignmentReference;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Lock;
use Closure;
use PhpOption\Option;

/**
 * Core's private writes and reads of the one current holder per record. Every call runs inside an assignment
 * transaction; the writer and retirement decide who may do what before they call it.
 */
final readonly class AssignmentStorage implements AssignmentStorageContract
{
    /**
     * @param  AssignmentRecordResolver<AssignmentRecord>  $record
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private AssignmentRecordResolver $record,

        // ----------[ Dependencies ]----------

        private ResultFrameFactory $replies,
        private Transaction $transaction,

    ) {}

    /**
     * The record's current assignment, its row locked for update.
     *
     * @return Option<Assignment>
     */
    public function lockCurrent(RecordIdentity $record): Option
    {
        $this->assertInTransaction();
        $assignment = $this->record->forRecord($record)->locked()->optional()->resolve();

        return $assignment->map(static fn (AssignmentRecord $held) => $held->to_assignment);
    }

    /**
     * The record's current assignment, locked, when it is still the one the caller read.
     *
     * @throws AssignmentConflict
     */
    public function lockExpected(RecordIdentity $record, AssignmentReference $expected): Assignment
    {
        $current = $this->lockCurrent($record);

        if ($this->hasUnexpectedAssignment($current, $expected)) {
            throw AssignmentConflict::staleReference($record);
        }

        return $current->get();
    }

    /**
     * Gives an unheld record to the holder and answers the record's assignment afterwards: the new one, or the one
     * another transaction made first. The unique record key decides the winner without aborting this transaction; a
     * winner this snapshot cannot see raises a serialization failure, and the transaction runs again.
     */
    public function assignIfUnassigned(RecordIdentity $record, AssigneeIdentity $holder): Assignment
    {
        $this->assertInTransaction();
        AssignmentRecord::createForFreeRecord($record, $holder);

        return $this->record->forRecord($record)->locked()->one()->resolve()->to_assignment;
    }

    /**
     * Replaces the record's assignment with a new row for the holder, so the old reference no longer matches.
     */
    public function replace(Assignment $current, AssigneeIdentity $holder): Assignment
    {
        $this->assertInTransaction();
        AssignmentRecord::query()->forRecord($current->record)->whereKey($current->reference->id)->delete();
        $this->replies->afterCommit(new AssignmentsEnded([$current->reference->id]));

        return AssignmentRecord::create($current->record, $holder)->to_assignment;
    }

    public function remove(Assignment $current): void
    {
        $this->assertInTransaction();
        AssignmentRecord::query()->forRecord($current->record)->whereKey($current->reference->id)->delete();
        $this->replies->afterCommit(new AssignmentsEnded([$current->reference->id]));
    }

    /**
     * Removes every assignment the actor holds, of every record type, without asking any owner, for Core's retirement
     * of that actor.
     */
    public function releaseAll(AssigneeIdentity $holder): AssignmentResult
    {
        return $this->releaseWhere($holder, static fn (array $assignments) => $assignments);
    }

    public function releaseWhere(AssigneeIdentity $holder, Closure $choose): AssignmentResult
    {
        $this->assertInTransaction();

        $held = $this->heldAssignments($holder);
        $released = $choose($held);

        if ($this->hasReleasedAssignments($released)) {
            $endedIds = array_map(fn (Assignment $assignment) => $assignment->reference->id, $released);
            AssignmentRecord::query()->heldForRetirement($holder)->whereKey($endedIds)->delete();
            $this->replies->afterCommit(new AssignmentsEnded($endedIds));
        }

        return $this->releaseResult($released);
    }

    /**
     * @throws AssignmentTransactionRequired
     */
    private function assertInTransaction(): void
    {
        if (! $this->transaction->isOpen()) {
            throw AssignmentTransactionRequired::forStore();
        }
    }

    /** @return list<Assignment> */
    private function heldAssignments(AssigneeIdentity $holder): array
    {
        $assignments = $this->record->heldForRetirement($holder)->locked()->many()->resolve();

        $held = $assignments->map(fn (AssignmentRecord $assignment) => $assignment->to_assignment)->values();

        return [...$held];
    }

    /** @param list<Assignment> $released */
    private function releaseResult(array $released): AssignmentResult
    {
        $outcomes = array_map(
            fn (Assignment $assignment) => new AssignmentOutcome(
                $assignment->record,
                null,
                AssignmentOutcomeType::Changed,
            ),
            $released,
        );

        $changes = array_map(
            fn (Assignment $assignment) => new AssignmentChange($assignment->record, $assignment),
            $released,
        );

        return new AssignmentResult(
            $outcomes,
            $changes,
        );
    }

    /** @phpstan-assert-if-true !array{} $released */
    private function hasReleasedAssignments(mixed $released): bool
    {
        return $released !== [];
    }

    /** @param  \PhpOption\Option<*>  $current */
    private function hasUnexpectedAssignment(
        \PhpOption\Option $current,
        \App\Support\Assign\AssignmentReference $expected,
    ): bool
    {
        return $current->isEmpty() || ! $current->get()->reference->isSameAs($expected);
    }
}
