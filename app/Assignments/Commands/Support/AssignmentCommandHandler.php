<?php

declare(strict_types=1);

namespace App\Assignments\Commands\Support;

use App\Access\Contracts\CleanupAdmission;
use App\Access\Contracts\CurrentAuthorizer;
use App\Actors\ActorReference;
use App\Agents\Enums\AccessType;
use App\Assignments\AdmittedAssignment;
use App\Assignments\AssignmentGroup;
use App\Assignments\Commands\AssignRecordForCleanup\AssignRecordForCleanupCommand;
use App\Assignments\Contracts\AssigneeLockService;
use App\Assignments\Contracts\AssignmentDestinationQuery;
use App\Assignments\Contracts\AssignmentProviderRegistry;
use App\Assignments\Contracts\AssignmentTransaction;
use App\Assignments\Enums\AssignmentReason;
use App\Assignments\Events\AssignmentsChanged;
use App\Assignments\Exceptions\AssignmentConflict;
use App\Assignments\Exceptions\AssignmentRootFinished;
use App\Assignments\Policies\AssignmentPolicy;
use App\Assignments\Storage\AssignmentStorage;
use App\Assignments\Support\AssignmentBatch;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Projects\Contracts\ProjectJoinValidator;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\Assignment;
use App\Support\Assign\AssignmentReference;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;
use Closure;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The shared steps of the assignment commands: admitting a holder for a record, giving, replacing and taking a
 * record's assignment, and changing a group of records together.
 */
abstract readonly class AssignmentCommandHandler implements CommandHandler
{
    public function __construct(
        private CurrentAuthorizer $authorizer,
        private CleanupAdmission $cleanup,
        private AssignmentProviderRegistry $providers,
        private AssigneeLockService $locks,
        private AssignmentDestinationQuery $destinations,
        private ProjectJoinValidator $edges,
        protected AssignmentTransaction $transaction,
        protected AssignmentStorage $store,
        protected AssignmentBatch $batch,
    ) {}

    /**
     * The holder the caller may give the record to, refused when the caller may not or the holder may not hold it.
     */
    protected function admitted(RecordIdentity $record, AssigneeIdentity $requested, ActorReference $caller): AdmittedAssignment
    {
        $this->providers->assertRegistered($record->type);
        $callerIdentity = AssigneeIdentity::ofActorReference($caller);
        $access = AssignmentPolicy::accessFor($callerIdentity, $requested);
        $this->authorizer->authorize(AssignmentPolicy::class, AssignmentPolicy::model(), $access);

        return $this->holderFor($record, $requested);
    }

    /**
     * The holder a cleanup may give the record to, with no policy check of the caller.
     */
    protected function admittedForCleanup(RecordIdentity $record, AssigneeIdentity $requested): AdmittedAssignment
    {
        $this->providers->assertRegistered($record->type);
        $this->cleanup->assertCleanupGranted(AssignRecordForCleanupCommand::FILL_SCOPE);

        return $this->holderFor($record, $requested);
    }

    /**
     * Gives the record to its admitted holder, unchanged when that holder has it already.
     *
     * @throws AssignmentConflict when another holds it
     */
    protected function given(AdmittedAssignment $admitted): AssignmentResult
    {
        $record = $admitted->record;
        $current = $this->store->lockCurrent($record);

        if ($current->isDefined()) {
            return self::unchangedIfHeldBy($current->get(), $admitted->resolved);
        }

        $after = $this->store->assignIfUnassigned($record, $admitted->resolved);

        return AssignmentResult::changed($record, null, $after);
    }

    /**
     * Gives the record held as the caller saw it to its admitted holder, unchanged when that holder has it already.
     */
    protected function replaced(AdmittedAssignment $admitted, AssignmentReference $expected): AssignmentResult
    {
        $current = $this->store->lockExpected($admitted->record, $expected);

        if ($current->holder()->isSameAs($admitted->resolved)) {
            return AssignmentResult::unchanged($current->record, $current);
        }

        $after = $this->store->replace($current, $admitted->resolved);

        return AssignmentResult::changed($admitted->record, $current, $after);
    }

    /**
     * Takes the record from its holder as the caller saw it held; unchanged when nobody holds it.
     */
    protected function taken(RecordIdentity $record, AssignmentReference $expected): AssignmentResult
    {
        $this->providers->assertRegistered($record->type);
        $this->providers->recordProvider($record->type)->requireAssignable($record);

        if ($this->store->lockCurrent($record)->isEmpty()) {
            return AssignmentResult::unchanged($record, null);
        }

        $current = $this->store->lockExpected($record, $expected);
        $this->store->remove($current);

        return AssignmentResult::changed($record, $current, null);
    }

    /**
     * The holder the caller may give a group's root to, refused when another holder has that root.
     *
     * @throws AssignmentConflict
     */
    protected function admittedToFreeRoot(RecordIdentity $root, AssigneeIdentity $requested, ActorReference $caller): AdmittedAssignment
    {
        $admitted = $this->admitted($root, $requested, $caller);
        $current = $this->store->lockCurrent($root);

        if ($current->isDefined() && ! $current->get()->holder()->isSameAs($admitted->resolved)) {
            throw AssignmentConflict::heldByAnother($root);
        }

        return $admitted;
    }

    /**
     * Authorizes the caller to take assignments away.
     */
    protected function assertCanUnassign(): void
    {
        $this->authorizer->authorize(AssignmentPolicy::class, AssignmentPolicy::model(), AccessType::Delete);
    }

    /**
     * The group's records checked, refused when its root is finished.
     *
     * @return array{AssignmentGroup, list<RecordIdentity>}
     */
    protected function checkedGroup(AssignmentGroup $records): array
    {
        [$group, $finished] = $this->batch->checkedGroup($records);

        if ($this->batch->isFinished($group->root, $finished)) {
            $recovery = $this->providers->recordProvider($group->root->type)->finishedRecovery($group->root);

            throw AssignmentRootFinished::for($group->root, $recovery->getOrElse(null));
        }

        return [
            $group,
            $finished,
        ];
    }

    /**
     * The group checked, its root locked as the caller saw it held.
     *
     * @return array{AssignmentGroup, list<RecordIdentity>}
     */
    protected function expectedGroup(AssignmentGroup $records, AssignmentReference $root): array
    {
        [$group, $finished] = $this->checkedGroup($records);
        $this->store->lockExpected($group->root, $root);

        return [
            $group,
            $finished,
        ];
    }

    /**
     * Gives every unfinished record of the group to the holder, and skips the finished ones.
     *
     * @param  list<RecordIdentity>  $finished
     */
    protected function groupGiven(AssignmentGroup $group, array $finished, AssigneeIdentity $holder): AssignmentResult
    {
        return $this->eachUnfinished(
            $group,
            $finished,
            fn (RecordIdentity $record): AssignmentResult => $this->batch->giveTo($record, $holder),
        );
    }

    /**
     * Takes every unfinished record of the group from its holder, and skips the finished ones.
     *
     * @param  list<RecordIdentity>  $finished
     */
    protected function groupCleared(AssignmentGroup $group, array $finished): AssignmentResult
    {
        return $this->eachUnfinished($group, $finished, $this->batch->clear(...));
    }

    /**
     * The fact of a change for the bus to send once it is saved; none when nothing changed.
     *
     * @return Option<AfterCommit>
     */
    protected static function changeFact(ActorReference $actor, AssignmentReason $reason, AssignmentResult $change): Option
    {
        if (! $change->hasChanges()) {
            return None::create();
        }

        $fact = AssignmentsChanged::forChange($actor, $reason, $change);

        return Some::create(new AfterCommit($fact));
    }

    private function holderFor(RecordIdentity $record, AssigneeIdentity $requested): AdmittedAssignment
    {
        $this->locks->lockShared([$requested]);
        $holder = $this->destinations->resolve($requested);
        $resolved = $holder->assigneeIdentity();
        $this->locks->lockShared([$resolved]);
        $assignable = $this->providers->recordProvider($record->type)->requireAssignable($record);
        $this->edges->assertJoinable($holder, $assignable);

        return new AdmittedAssignment($record, $requested, $resolved);
    }

    private static function unchangedIfHeldBy(Assignment $current, AssigneeIdentity $recipient): AssignmentResult
    {
        if (! $current->holder()->isSameAs($recipient)) {
            throw AssignmentConflict::heldByAnother($current->record);
        }

        return AssignmentResult::unchanged($current->record, $current);
    }

    /**
     * @param  list<RecordIdentity>  $finished
     * @param  Closure(RecordIdentity): AssignmentResult  $change
     */
    private function eachUnfinished(AssignmentGroup $group, array $finished, Closure $change): AssignmentResult
    {
        $changes = [];

        foreach ($group->records as $record) {
            $changes[] = $this->changeUnlessFinished($record, $finished, $change);
        }

        return AssignmentResult::combined($changes);
    }

    /**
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
