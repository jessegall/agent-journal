<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments\Commands\Support;

use App\Deprecated\Assignments\AssignmentChange;
use App\Deprecated\Assignments\AssignmentOutcome;
use App\Deprecated\Assignments\Enums\AssignmentOutcomeType;
use App\Deprecated\Assignments\Exceptions\AssignmentConflict;
use App\Deprecated\Records\Models\AssignmentRecord;
use App\Deprecated\Resolvers\Records\LockedRecordAssignmentResolver;
use App\Deprecated\Resolvers\Records\RetiringHolderAssignmentResolver;
use App\Deprecated\Support\Assign\AssigneeIdentity;
use App\Deprecated\Support\Assign\Assignment;
use App\Deprecated\Support\Assign\AssignmentReference;
use App\Deprecated\Support\AssignmentResult;
use App\Deprecated\Support\Data\RecordIdentity;
use Closure;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The writes and reads of the one current holder per record, for the handlers that assign: each runs inside the
 * command's transaction, and the handler decides who may do what before it calls them.
 *
 * @deprecated
 */
trait StoresAssignments
{
    /**
     * The record's current assignment, its row locked for update.
     *
     * @return Option<Assignment>
     */
    private function lockCurrentAssignment(RecordIdentity $record): Option
    {
        return $this->lockedAssignmentRecord($record)->map(static fn (AssignmentRecord $held) => $held->to_assignment);
    }

    /**
     * The record's current assignment, locked, when it is still the one the caller read.
     *
     * @throws AssignmentConflict
     */
    private function lockExpectedAssignment(RecordIdentity $record, AssignmentReference $expected): Assignment
    {
        $current = $this->lockCurrentAssignment($record);

        if ($this->hasUnexpectedAssignment($current, $expected)) {
            throw AssignmentConflict::staleReference($record);
        }

        return $current->get();
    }

    /**
     * Gives an unheld record to the holder and answers the record's assignment afterwards: the new one, or the one it
     * already had. Two transactions that both find it unheld collide on the unique record key, and the second fails.
     */
    private function assignIfUnassigned(RecordIdentity $record, AssigneeIdentity $holder): Assignment
    {
        $current = $this->lockCurrentAssignment($record);

        return $current->getOrCall(fn (): Assignment => AssignmentRecord::create($record, $holder)->to_assignment);
    }

    /**
     * Replaces the record's assignment with a new row for the holder, so the old reference no longer matches.
     */
    private function replaceAssignment(Assignment $current, AssigneeIdentity $holder): Assignment
    {
        $this->endCurrentAssignment($current);

        return AssignmentRecord::create($current->record, $holder)->to_assignment;
    }

    private function removeAssignment(Assignment $current): void
    {
        $this->endCurrentAssignment($current);
    }

    /**
     * Removes every assignment the actor holds, of every record type, without asking any owner, for Core's retirement
     * of that actor.
     */
    private function releaseAllAssignments(AssigneeIdentity $holder): AssignmentResult
    {
        return $this->releaseAssignmentsWhere($holder, static fn (array $assignments) => $assignments);
    }

    private function releaseAssignmentsWhere(AssigneeIdentity $holder, Closure $choose): AssignmentResult
    {
        $records = RetiringHolderAssignmentResolver::of($holder)->resolve();
        $held = $this->assignmentsOf($records);
        $released = $choose($held);
        $endedIds = array_map(static fn (Assignment $assignment) => $assignment->reference->id, $released);

        foreach ($records->only($endedIds) as $record) {
            $this->endAssignment($record);
        }

        return $this->assignmentReleaseResult($released);
    }

    private function endAssignment(AssignmentRecord $record): void
    {
        $record->end();
    }

    /**
     * The record's assignment row, locked for update.
     *
     * @return Option<AssignmentRecord>
     */
    private function lockedAssignmentRecord(RecordIdentity $record): Option
    {

        return LockedRecordAssignmentResolver::of($record)->resolve();
    }

    /**
     * Ends the record's assignment row when it is still the one the caller read.
     */
    private function endCurrentAssignment(Assignment $current): void
    {
        $held = $this->lockedAssignmentRecord($current->record)->filter(
            static fn (AssignmentRecord $record) => $record->id === $current->reference->id,
        );

        if ($held->isDefined()) {
            $held->get()->end();
        }
    }

    /**
     * @param  list<Assignment>  $released
     */
    private function assignmentReleaseResult(array $released): AssignmentResult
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

    /**
     * @param  \PhpOption\Option<*>  $current
     */
    private function hasUnexpectedAssignment(
        Option $current,
        AssignmentReference $expected,
    ): bool {
        return $current->isEmpty() || ! $current->get()->reference->isSameAs($expected);
    }

    /**
     * @param  Collection<string, AssignmentRecord>  $records
     * @return list<Assignment>
     */
    private function assignmentsOf(Collection $records): array
    {
        $assignments = $records->map(static fn (AssignmentRecord $record) => $record->to_assignment);

        return array_values($assignments->all());
    }
}
