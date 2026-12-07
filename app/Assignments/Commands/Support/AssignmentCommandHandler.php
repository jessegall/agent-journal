<?php

declare(strict_types=1);

namespace App\Assignments\Commands\Support;

use App\Access\Contracts\CleanupAdmission;
use App\Access\Exceptions\ActorNotAllowed;
use App\Actors\ActorReference;
use App\Agents\Enums\AccessType;
use App\Assignments\AdmittedAssignment;
use App\Assignments\AssignmentGroup;
use App\Assignments\AssignmentOutcome;
use App\Assignments\Commands\AssignRecordForCleanup\AssignRecordForCleanupCommand;
use App\Assignments\Contracts\AssignmentProviderRegistry;
use App\Assignments\Contracts\AssignmentTransaction;
use App\Assignments\DestinationRegistry;
use App\Assignments\Enums\AssignmentOutcomeType;
use App\Assignments\Enums\AssignmentReason;
use App\Assignments\Events\AssignmentsChanged;
use App\Assignments\Exceptions\AssignmentConflict;
use App\Assignments\Exceptions\AssignmentRootFinished;
use App\Assignments\Policies\AssignmentPolicy;
use App\Assignments\Storage\AssignmentStorage;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Contracts\ProjectJoinValidator;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\Assignment;
use App\Support\Assign\AssignmentReference;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;
use Closure;
use Illuminate\Contracts\Auth\Access\Gate;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The shared steps of the assignment commands: admitting a holder for a record, giving, replacing and taking a
 * record's assignment, and changing a group of records together.
 */
abstract readonly class AssignmentCommandHandler implements CommandHandler
{
    /**
     * The services the assignment steps share: the caller's authorization, the record and assignee providers, the
     * destination of each assignee and the assignment rows.
     */
    public function __construct(
        private Gate $authorizer,
        private CleanupAdmission $cleanup,
        private AssignmentProviderRegistry $providers,
        private DestinationRegistry $destinations,
        private ProjectJoinValidator $edges,
        protected AssignmentTransaction $transaction,
        protected AssignmentStorage $store,
    ) {}

    /**
     * The holder the caller may give the record to, refused when the caller may not or the holder may not hold it.
     */
    protected function admitted(RecordIdentity $record, AssigneeIdentity $requested, ActorReference $caller): AdmittedAssignment
    {
        $this->providers->assertRegistered($record->type);
        $callerIdentity = AssigneeIdentity::ofActorReference($caller);
        $access = AssignmentPolicy::accessFor($callerIdentity, $requested);

        if ($this->authorizer->denies($access->ability(), AssignmentPolicy::model())) {
            throw ActorNotAllowed::to($access, 'assignment');
        }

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
        if ($this->authorizer->denies(AccessType::Delete->ability(), AssignmentPolicy::model())) {
            throw ActorNotAllowed::to(AccessType::Delete, 'assignment');
        }
    }

    /**
     * The group's records checked, refused when its root is finished.
     *
     * @return array{AssignmentGroup, list<RecordIdentity>}
     */
    protected function checkedGroup(AssignmentGroup $records): array
    {
        $group = $records;
        $finished = $this->finishedOf($group);

        if (self::isFinished($group->root, $finished)) {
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
            fn (RecordIdentity $record): AssignmentResult => $this->givenTo($record, $holder),
        );
    }

    /**
     * Takes every unfinished record of the group from its holder, and skips the finished ones.
     *
     * @param  list<RecordIdentity>  $finished
     */
    protected function groupCleared(AssignmentGroup $group, array $finished): AssignmentResult
    {
        return $this->eachUnfinished($group, $finished, $this->cleared(...));
    }

    /**
     * The fact of a change, for the bus to send once it is saved; none when nothing changed.
     *
     * @return Option<AssignmentsChanged>
     */
    protected static function changeFact(ActorReference $actor, AssignmentReason $reason, AssignmentResult $change): Option
    {
        if (! $change->hasChanges()) {
            return None::create();
        }

        $fact = AssignmentsChanged::forChange($actor, $reason, $change);

        return Some::create($fact);
    }

    private function holderFor(RecordIdentity $record, AssigneeIdentity $requested): AdmittedAssignment
    {
        $this->lockEligible($requested);
        $holder = $this->destinations->destinationsFor($requested)->assignee();
        $resolved = $holder->assigneeIdentity();
        $this->lockEligible($resolved);
        $assignable = $this->providers->recordProvider($record->type)->requireAssignable($record);
        $this->edges->assertJoinable($holder, $assignable);

        return new AdmittedAssignment($record, $requested, $resolved);
    }

    /**
     * Refuses an assignee that may not hold work, under a lock that holds until the change is saved.
     */
    private function lockEligible(AssigneeIdentity $assignee): void
    {
        $this->providers->assigneeProvider($assignee->type)->requireEligible($assignee);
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
        if (self::isFinished($record, $finished)) {
            return $this->skipped($record);
        }

        return $change($record);
    }

    /**
     * The group's records that are finished, each checked under a key-share lock first.
     *
     * @return list<RecordIdentity>
     */
    private function finishedOf(AssignmentGroup $group): array
    {
        $byType = [];

        foreach ($group->records as $record) {
            $this->providers->assertRegistered($record->type);
        }

        foreach ($group->records as $record) {
            $byType[$record->type][] = $this->providers->recordProvider($record->type)->requireAssignable($record);
        }

        $finished = [];

        foreach ($byType as $type => $assignable) {
            array_push($finished, ...$this->providers->recordProvider($type)->finishedRecords($assignable));
        }

        return $finished;
    }

    /**
     * @param  list<RecordIdentity>  $finished
     */
    private static function isFinished(RecordIdentity $record, array $finished): bool
    {
        foreach ($finished as $over) {
            if ($over->isSameAs($record)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Gives the record to the recipient: fills it when unheld, replaces another holder, leaves the same holder.
     */
    private function givenTo(RecordIdentity $record, AssigneeIdentity $recipient): AssignmentResult
    {
        $current = $this->store->lockCurrent($record);

        if ($current->isEmpty()) {
            $after = $this->store->assignIfUnassigned($record, $recipient);

            return AssignmentResult::changed($record, null, $after);
        }

        $held = $current->get();

        if ($held->holder()->isSameAs($recipient)) {
            return AssignmentResult::unchanged($record, $held);
        }

        $after = $this->store->replace($held, $recipient);

        return AssignmentResult::changed($record, $held, $after);
    }

    private function cleared(RecordIdentity $record): AssignmentResult
    {
        $current = $this->store->lockCurrent($record);

        if ($current->isEmpty()) {
            return AssignmentResult::unchanged($record, null);
        }

        $held = $current->get();
        $this->store->remove($held);

        return AssignmentResult::changed($record, $held, null);
    }

    private function skipped(RecordIdentity $record): AssignmentResult
    {
        $current = $this->store->lockCurrent($record)->getOrElse(null);
        $outcome = new AssignmentOutcome($record, $current, AssignmentOutcomeType::SkippedFinished);

        return new AssignmentResult([$outcome], []);
    }
}
