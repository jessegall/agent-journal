<?php

declare(strict_types=1);

namespace App\Assignments\Repositories;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Assignments\AutoAssignmentChange;
use App\Assignments\AutoAssignmentStatuses;
use App\Assignments\AutoAssignmentView;
use App\Assignments\Contracts\AssignmentTransaction;
use App\Assignments\Contracts\AutoAssignmentAccess;
use App\Assignments\Contracts\AutoAssignmentRepository as AutoAssignmentRepositoryContract;
use App\Assignments\CursorPage;
use App\Assignments\Exceptions\AutoAssignmentMissing;
use App\Assignments\Exceptions\AutoAssignmentRevisionChanged;
use App\Records\Models\AutoAssignment;
use App\Support\AutoAssignmentFact;
use App\Support\AutoAssignmentInput;
use App\Support\AutoAssignmentKey;
use App\Support\Data\CandidatesReference;
use App\Support\IdListPage;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The auto-assignments kept in their table: read by key or by page, and changed only inside the bus's repeatable-read
 * transaction against the revision the caller read.
 */
final readonly class AutoAssignmentRepository implements AutoAssignmentRepositoryContract
{
    public function __construct(
        private AssignmentTransaction $transaction,
        private CurrentActor $actors,
        private AutoAssignmentAccess $access,
        private AutoAssignmentStatuses $statuses,
    ) {}

    public function forActor(AutoAssignmentKey $key): Option
    {
        $record = AutoAssignment::query()->forKey($key)->first();

        if ($record === null) {
            return None::create();
        }

        return Some::create($record->toFact());
    }

    public function status(AutoAssignmentKey $key): AutoAssignmentView
    {
        $this->access->assertCanRead($this->actors->actor(), $key->actor);
        $record = AutoAssignment::query()->forKey($key)->first();

        if ($record === null) {
            return AutoAssignmentView::never();
        }

        return $this->statuses->of($record);
    }

    /**
     * @return CursorPage<AutoAssignmentFact>
     */
    public function enabled(IdListPage $page): CursorPage
    {
        return AutoAssignment::resolveEnabledPage($page);
    }

    /**
     * @return CursorPage<AutoAssignmentFact>
     */
    public function listFor(ActorReference $actor, IdListPage $page): CursorPage
    {
        return AutoAssignment::resolvePageFor($actor, $page);
    }

    public function enable(AutoAssignmentInput $input, int $expectedRevision): AutoAssignmentChange
    {
        $this->transaction->assertOpen();
        $existing = AutoAssignment::findLockedFor($input->key);

        if ($existing->isEmpty()) {
            return $this->enableFirst($input, $expectedRevision);
        }

        return $this->reconfigure($existing->get(), $expectedRevision, true, $input->candidates, $input->size);
    }

    public function configure(AutoAssignmentInput $input, int $expectedRevision): AutoAssignmentChange
    {
        $this->transaction->assertOpen();
        $record = AutoAssignment::findLockedFor($input->key)->getOrThrow(AutoAssignmentMissing::forKey($input->key));

        return $this->reconfigure($record, $expectedRevision, $record->enabled, $input->candidates, $input->size);
    }

    public function disable(AutoAssignmentKey $key, int $expectedRevision): AutoAssignmentChange
    {
        $this->transaction->assertOpen();
        $existing = AutoAssignment::findLockedFor($key);

        if ($existing->isEmpty()) {
            return $this->unchangedMissing($expectedRevision);
        }

        $record = $existing->get();

        return $this->reconfigure($record, $expectedRevision, false, $record->pool, $record->size);
    }

    /**
     * @throws AutoAssignmentRevisionChanged
     */
    private function reconfigure(
        AutoAssignment $record,
        int $expectedRevision,
        bool $isEnabled,
        CandidatesReference $candidates,
        int $size,
    ): AutoAssignmentChange {
        $this->assertAtRevision($record, $expectedRevision);
        $changed = $record->configure($isEnabled, $candidates, $size);

        return new AutoAssignmentChange($changed, $record->configuration_revision);
    }

    /**
     * @throws AutoAssignmentRevisionChanged
     */
    private function enableFirst(AutoAssignmentInput $input, int $expectedRevision): AutoAssignmentChange
    {
        $this->unchangedMissing($expectedRevision);
        $record = AutoAssignment::create($input);

        return new AutoAssignmentChange(true, $record->configuration_revision);
    }

    /**
     * A missing auto-assignment is off at revision 0; any other expected revision is stale.
     *
     * @throws AutoAssignmentRevisionChanged
     */
    private function unchangedMissing(int $expectedRevision): AutoAssignmentChange
    {
        if ($expectedRevision !== 0) {
            throw AutoAssignmentRevisionChanged::for($expectedRevision, 0);
        }

        return new AutoAssignmentChange(false, 0);
    }

    /**
     * @throws AutoAssignmentRevisionChanged
     */
    private function assertAtRevision(AutoAssignment $record, int $expectedRevision): void
    {
        if (! $record->isAtRevision($expectedRevision)) {
            throw AutoAssignmentRevisionChanged::for($expectedRevision, $record->configuration_revision);
        }
    }
}
