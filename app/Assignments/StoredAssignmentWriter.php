<?php

declare(strict_types=1);

namespace App\Assignments;

use App\Access\Contracts\CurrentAuthorizer;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Enums\AccessType;
use App\Assignments\Contracts\AssignmentProviders;
use App\Assignments\Contracts\AssignmentTransaction;
use App\Assignments\Contracts\AssignmentWriter;
use App\Assignments\Contracts\CleanupAssignmentWriter;
use App\Assignments\Enums\AssignmentOutcomeType;
use App\Assignments\Enums\AssignmentReason;
use App\Assignments\Events\AssignmentsChanged;
use App\Assignments\Exceptions\AssignmentConflict;
use App\Assignments\Exceptions\AssignmentRootFinished;
use App\Assignments\Policies\AssignmentRecipientPolicy;
use App\Assignments\Storage\AssignmentStorage;
use App\Assignments\Support\AssignmentBatch;
use App\Bus\Results\ResultFrames;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\Assignment;
use App\Support\Assign\AssignmentReference;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;
use Closure;

/**
 * The assignment writer: in one repeatable-read transaction it checks the caller may give out work and the recipient
 * may receive it, locks both in type and id order, takes the record from its owner, then changes the one holding and
 * raises its fact. The caller is this request's actor.
 */
final readonly class StoredAssignmentWriter implements
    AssignmentWriter,
    CleanupAssignmentWriter
{
    public function __construct(
        private CurrentActor $actors,
        private CurrentAuthorizer $authorizer,
        private AssignmentProviders $providers,
        private AssignmentTransaction $transaction,
        private AssignmentStorage $store,
        private ResultFrames $replies,
        private AssignmentBatch $batch,
        private AssignmentAdmissionService $admission,
    ) {}

    public function assign(RecordIdentity $record, AssigneeIdentity $recipient): AssignmentResult
    {
        $this->transaction->assertOpen();

        return $this->assignAdmitted($this->admission->admitPublic($record, $recipient));
    }

    public function assignForCleanup(RecordIdentity $record, AssigneeIdentity $recipient): AssignmentResult
    {
        $this->transaction->assertOpen();

        return $this->assignAdmitted($this->admission->admitCleanup($record, $recipient));
    }

    private function assignAdmitted(AdmittedAssignment $admitted): AssignmentResult
    {
        $record = $admitted->record;
        $current = $this->store->lockCurrent($record);

        if ($current->isDefined()) {
            return $this->unchangedIfHeldBy($current->get(), $admitted->resolved)->forRequest($admitted->request());
        }

        $after = $this->store->assignIfUnheld($record, $admitted->resolved);

        return $this->changed(AssignmentReason::Assigned, $record, null, $after)->forRequest($admitted->request());
    }

    public function reassign(
        RecordIdentity $record,
        AssignmentReference $expected,
        AssigneeIdentity $recipient,
    ): AssignmentResult {
        $this->transaction->assertOpen();
        $admitted = $this->admission->admitPublic($record, $recipient);

        return $this->replaceAdmitted($admitted, $expected);
    }

    private function replaceAdmitted(AdmittedAssignment $admitted, AssignmentReference $expected): AssignmentResult
    {
        $current = $this->store->lockExpected($admitted->record, $expected);

        if ($current->holder()->isSameAs($admitted->resolved)) {
            return $this->unchanged($current)->forRequest($admitted->request());
        }

        $after = $this->store->replace($current, $admitted->resolved);

        return $this->changed(
            AssignmentReason::Reassigned,
            $admitted->record,
            $current,
            $after,
        )->forRequest($admitted->request());
    }

    public function unassign(RecordIdentity $record, AssignmentReference $expected): AssignmentResult
    {
        $this->providers->assertPublic($record->type);
        $this->transaction->assertOpen();
        $this->assertCanUnassign();
        $this->providers->recordProvider($record->type)->requireAssignable($record);

        if ($this->store->lockCurrent($record)->isEmpty()) {
            return new AssignmentResult([new AssignmentOutcome($record, null, AssignmentOutcomeType::Unchanged)], []);
        }

        $current = $this->store->lockExpected($record, $expected);
        $this->store->remove($current);

        return $this->changed(AssignmentReason::Unassigned, $record, $current, null);
    }

    public function assignUnfinished(AssigneeIdentity $recipient, AssignmentGroup $records): AssignmentResult
    {
        $this->transaction->assertOpen();
        [$group, $finished] = $this->checkedGroup($records);
        $admitted = $this->admission->admitPublic($group->root, $recipient);
        $root = $this->store->lockCurrent($group->root);

        if ($root->isDefined() && ! $root->get()->holder()->isSameAs($admitted->resolved)) {
            throw AssignmentConflict::heldByAnother($group->root);
        }

        $change = $this->each(
            $group,
            $finished,
            fn (RecordIdentity $record) => $this->batch->giveTo($record, $admitted->resolved),
        );

        return $this->published(AssignmentReason::Assigned, $change)->forRequest($admitted->request());
    }

    public function reassignUnfinished(
        AssignmentReference $expectedRoot,
        AssigneeIdentity $recipient,
        AssignmentGroup $records,
    ): AssignmentResult {
        [$group, $finished] = $this->expectedGroup($records, $expectedRoot);
        $admitted = $this->admission->admitPublic($group->root, $recipient);

        $change = $this->each(
            $group,
            $finished,
            fn (RecordIdentity $record) => $this->batch->giveTo($record, $admitted->resolved),
        );

        return $this->published(AssignmentReason::Reassigned, $change)->forRequest($admitted->request());
    }

    public function unassignUnfinished(AssignmentReference $expectedRoot, AssignmentGroup $records): AssignmentResult
    {
        $this->assertCanUnassign();
        [$group, $finished] = $this->expectedGroup($records, $expectedRoot);

        $change = $this->each($group, $finished, fn (RecordIdentity $record) => $this->batch->clear($record));

        return $this->published(
            AssignmentReason::Unassigned,
            $change,
        );
    }

    /**
     * The owner's group checked, its root locked as the caller saw it held; refused when it is held otherwise now.
     *
     * @return array{AssignmentGroup, list<RecordIdentity>}
     */
    private function expectedGroup(AssignmentGroup $records, AssignmentReference $expectedRoot): array
    {
        $this->transaction->assertOpen();
        [$group, $finished] = $this->checkedGroup($records);
        $this->store->lockExpected($group->root, $expectedRoot);

        return [
            $group,
            $finished,
        ];
    }

    /**
     * The owner's group, every record checked, refused when its root is finished.
     *
     * @return array{AssignmentGroup, list<RecordIdentity>}
     */
    private function checkedGroup(AssignmentGroup $records): array
    {
        [$group, $finished] = $this->batch->checkedGroup($records);

        if ($this->batch->isFinished($group->root, $finished)) {
            throw AssignmentRootFinished::for($group->root, $group->finishedRootRecovery);
        }

        return [
            $group,
            $finished,
        ];
    }

    /**
     * Applies the change to the root and every unfinished record, and skips the finished ones.
     *
     * @param  list<RecordIdentity>  $finished
     * @param  Closure(RecordIdentity): AssignmentResult  $change
     */
    private function each(AssignmentGroup $group, array $finished, Closure $change): AssignmentResult
    {
        $batches = array_map(
            fn (RecordIdentity $record) => $this->changeUnlessFinished($record, $finished, $change),
            $group->records,
        );

        return AssignmentResult::combined($batches);
    }

    private function published(AssignmentReason $reason, AssignmentResult $change): AssignmentResult
    {
        if ($change->hasChanges()) {
            $this->replies->afterCommit(AssignmentsChanged::forChange($this->actors->actor(), $reason, $change));
        }

        return $change;
    }

    /**
     * Authorizes the caller for the write, then checks the recipient may hold work, before anything changes.
     */
    private function assertCanUnassign(): void
    {
        $this->authorizer->authorize(
            AssignmentRecipientPolicy::class,
            AssignmentRecipientPolicy::model(),
            AccessType::Delete,
        );
    }

    private function unchangedIfHeldBy(Assignment $current, AssigneeIdentity $recipient): AssignmentResult
    {
        if (! $current->holder()->isSameAs($recipient)) {
            throw AssignmentConflict::heldByAnother($current->record);
        }

        return $this->unchanged($current);
    }

    private function unchanged(Assignment $current): AssignmentResult
    {
        return new AssignmentResult(
            [new AssignmentOutcome($current->record, $current, AssignmentOutcomeType::Unchanged)],
            [],
        );
    }

    private function changed(
        AssignmentReason $reason,
        RecordIdentity $record,
        Assignment|null $before,
        Assignment|null $after,
    ): AssignmentResult {
        $assignmentChange = new AssignmentResult(
            [new AssignmentOutcome($record, $after, AssignmentOutcomeType::Changed)],
            [new AssignmentChange($record, $before, $after)],
        );

        if ($assignmentChange->hasChanges()) {
            $this->replies->afterCommit(
                AssignmentsChanged::forChange($this->actors->actor(), $reason, $assignmentChange),
            );
        }

        return $assignmentChange;
    }

    /**
     * The record's change, or a skip when the batch already finished it.
     *
     * @param  list<RecordIdentity>  $finished
     * @param  Closure(RecordIdentity): AssignmentResult  $change
     */
    private function changeUnlessFinished(RecordIdentity $record, array $finished, Closure $change): AssignmentResult
    {
        if ($this->batch->isFinished($record, $finished)) {
            return $this->batch->skip($record);
        }

        return $change($record);
    }
}
