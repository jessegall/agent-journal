<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Assignments\Contracts\AssignmentProviderRegistry;
use App\Deprecated\Assignments\Contracts\AssignmentSource as AssignmentSourceContract;
use App\Deprecated\Assignments\Contracts\SharedHolderQuery;
use App\Deprecated\Assignments\Dtos\Support\HeldRecordSelection;
use App\Deprecated\Assignments\Exceptions\AssignmentTypeUnavailable;
use App\Deprecated\Http\Resolvers\Assignments\HeldRecordIdsResolver;
use App\Deprecated\Http\Resolvers\Assignments\RecordAssignmentsResolver;
use App\Deprecated\Records\Models\AssignmentRecord;
use App\Deprecated\Records\RecordIdPage;
use App\Deprecated\Support\Assign\AssigneeIdentity;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\Exceptions\InvalidAssignmentPage;
use App\Deprecated\Support\IdList;
use App\Deprecated\Support\IdListPage;
use Psr\Log\LoggerInterface;
use App\Deprecated\Assignments\AssignmentSet;

/**
 * Reads the assignments the actor of this request may see, in bounded batches: each record's owner says which records
 * are visible with one query per type, and Core reads their assignments with one more. A hidden record never shows,
 * not even as a count or in a cursor.
 *
 * @deprecated
 */
final readonly class AssignmentSource implements AssignmentSourceContract
{
    private const int LARGEST_BATCH = 100;

    public function __construct(

        private CurrentActor $actors,
        private AssignmentProviderRegistry $providers,
        private LoggerInterface $log,
        private SharedHolderQuery $shared,

    ) {}

    /**
     * @param  list<RecordIdentity>  $records
     */
    public function assignmentsFor(array $records): AssignmentSet
    {
        $this->actors->actor();

        if ($this->exceedsBatchLimit($records)) {
            throw InvalidAssignmentPage::forRecordCount(count($records));
        }

        $visibleIdsByType = $this->visibleIdsByType($records);

        if (! $this->hasVisibleIdsByType($visibleIdsByType)) {
            return new AssignmentSet([]);
        }

        return $this->assignmentSetOf($visibleIdsByType);
    }

    public function recordIdsFor(string $type, AssigneeIdentity $holder, IdListPage $page): RecordIdPage
    {
        $this->actors->actor();

        return $this->visiblePage($type, $holder, $page);
    }

    /**
     * The page of visible ids, read batch after batch of the holder's records until the page is full or none are left.
     */
    private function visiblePage(string $type, AssigneeIdentity $holder, IdListPage $page): RecordIdPage
    {
        $ids = [];
        $examinedUpTo = $page->afterId;

        while (true) {
            $candidates = $this->candidatesAfter($type, $holder, $examinedUpTo);

            if ($this->hasNoCandidates($candidates)) {
                return new RecordIdPage($ids);
            }

            $visible = $this->visibleIdsAmong($type, $candidates);

            foreach ($candidates as $candidate) {
                $examinedUpTo = $candidate;

                if ($this->isVisibleCandidate($candidate, $visible)) {
                    $ids[] = $candidate;
                }

                if ($this->fillsPage($page, $ids)) {
                    return new RecordIdPage($ids, $examinedUpTo);
                }
            }

            if ($this->isLastCandidateBatch($candidates)) {
                return new RecordIdPage($ids);
            }
        }
    }

    /**
     * The next batch of ids of records of the type the holder holds or shares, after the id given.
     *
     * @return list<string>
     */
    private function candidatesAfter(string $type, AssigneeIdentity $holder, string|null $afterId = null): array
    {
        $shared = $this->shared->sharedWith($holder);
        $page = new IdListPage($afterId, self::LARGEST_BATCH);
        $selection = new HeldRecordSelection($holder, $shared, $type, $page);

        return HeldRecordIdsResolver::of($selection)->resolve();
    }

    /**
     * The ids among the candidates whose records the caller may see.
     *
     * @param  list<string>  $candidates
     * @return list<string>
     */
    private function visibleIdsAmong(string $type, array $candidates): array
    {
        $records = array_map(fn (string $id) => new RecordIdentity($type, $id), $candidates);
        $visible = $this->visibleAmong($type, $records);

        return array_map(fn (RecordIdentity $record) => $record->id, $visible);
    }

    /**
     * @return list<string>
     */
    public function allRecordIdsFor(string $type, AssigneeIdentity $holder): array
    {
        $ids = [];
        $afterId = null;

        do {
            $page = $this->recordIdsFor($type, $holder, new IdListPage($afterId, IdListPage::LARGEST_LIMIT));
            array_push($ids, ...$page->ids);
            $afterId = $page->nextAfterId;
        } while ($afterId !== null);

        return $ids;
    }

    /**
     * The owner's visible subset of records of one type, kept to the records asked about.
     *
     * @param  list<RecordIdentity>  $records
     * @return list<RecordIdentity>
     *
     * @throws AssignmentTypeUnavailable
     */
    private function visibleAmong(string $type, array $records): array
    {
        try {
            $replied = $this->providers->recordProvider($type)->visibleRecords($records);
        } catch (AssignmentTypeUnavailable $unavailable) {
            $this->log->warning(
                'Assignments were read for a record type no installed domain provides.',
                ['type' => $type],
            );

            throw $unavailable;
        }

        $visible = array_filter(
            $records,
            fn (RecordIdentity $record) => $this->isReplied($record, $replied),
        );

        return array_values($visible);
    }

    /**
     * @param  list<RecordIdentity>  $replied
     */
    private function isReplied(RecordIdentity $record, array $replied): bool
    {
        return array_any(
            $replied,
            fn (RecordIdentity $reply) => $reply->isSameAs($record),
        );
    }

    /**
     * @param  list<RecordIdentity>  $records
     * @return array<string, list<string>>
     */
    private function visibleIdsByType(array $records): array
    {
        $visibleIdsByType = [];

        foreach (RecordIdentity::groupedByType($records) as $type => $ofType) {
            $visible = $this->visibleAmong($type, $ofType);
            $visibleIdsByType[$type] = array_map(fn (RecordIdentity $record) => $record->id, $visible);
        }

        return array_filter($visibleIdsByType);
    }

    /**
     * @param  array<string, list<string>>  $idsByType
     */
    private function assignmentLimit(array $idsByType): int
    {
        $counts = array_map(count(...), $idsByType);

        return array_sum($counts);
    }

    /**
     * The assignments of the visible records, oldest first, up to the limit their count allows.
     *
     * @param  array<string, list<string>>  $visibleIdsByType
     */
    private function assignmentSetOf(array $visibleIdsByType): AssignmentSet
    {
        $limit = $this->assignmentLimit($visibleIdsByType);
        $assignments = RecordAssignmentsResolver::oldest($visibleIdsByType, $limit)->resolve();
        $held = $assignments->map(fn (AssignmentRecord $assignment) => $assignment->to_assignment)->all();

        return new AssignmentSet([...$held]);
    }

    /**
     * @param  array<array-key, mixed>  $byType
     *
     * @phpstan-assert-if-true !array{} $byType
     */
    private function hasVisibleIdsByType(array $byType): bool
    {
        return $byType !== [];
    }

    /**
     * @param  string|list<string>  ...$ids
     */
    private function fillsPage(IdListPage $page, array|string ...$ids): bool
    {
        $flatIds = IdList::flatten($ids);

        return count($flatIds) === $page->limit;
    }

    /**
     * @param  array<array-key, mixed>  $records
     */
    private function exceedsBatchLimit(array $records): bool
    {
        return count($records) > self::LARGEST_BATCH;
    }

    /**
     * @param  array<array-key, mixed>  $candidates
     *
     * @phpstan-assert-if-true array{} $candidates
     */
    private function hasNoCandidates(array $candidates): bool
    {
        return $candidates === [];
    }

    /**
     * @param  list<string>  $candidates
     */
    private function isLastCandidateBatch(array $candidates): bool
    {
        return count($candidates) < self::LARGEST_BATCH;
    }

    /**
     * @param  array<array-key, mixed>  $visible
     */
    private function isVisibleCandidate(string $candidate, array $visible): bool
    {
        return in_array($candidate, $visible, true);
    }
}
