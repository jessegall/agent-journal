<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\AssignmentRecord;
use App\Records\Support\Eloquent\SignedInScope;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\Assignment;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The AssignmentRecord records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, AssignmentRecord>
 *
 * @method AssignmentRecordResolver<AssignmentRecord> one(string $id)
 * @method AssignmentRecordResolver<Option<AssignmentRecord>> option(string $id)
 * @method AssignmentRecordResolver collection(string ...$ids)
 * @method AssignmentRecordResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forRecords(string $type, list $ids)
 * @method AssignmentRecordResolver assignmentsFor(list $ids)
 * @method ScopedRecordSelection forRecord(RecordIdentity $record)
 * @method ScopedRecordSelection forAnyRecordsOldest(array $idsByType, int $limit)
 * @method AssignmentRecordResolver<list<string>> heldOrSharedRecordIds(AssigneeIdentity $holder, array $shared, string $type, string|null $after, int $limit)
 * @method ScopedRecordSelection heldForRetirement(AssigneeIdentity $holder)
 *
 * @phpstan-method AssignmentRecordResolver<Collection<int, AssignmentRecord>> collection(string ...$ids)
 * @phpstan-method AssignmentRecordResolver<LengthAwarePaginator<int, AssignmentRecord>> paginator(RecordPage $page, string ...$ids)
 * @phpstan-method AssignmentRecordResolver<array<string, Assignment>> assignmentsFor(list $ids)
 */
class AssignmentRecordResolver extends ModelResolver
{
    /**
     * @return class-string<AssignmentRecord>
     */
    public static function modelClass(): string
    {
        return AssignmentRecord::class;
    }

    /**
     * The current assignments of these records of one type, read by a trusted provider path.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<AssignmentRecord>
     */
    protected static function scopeForRecords(string $type, array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->withoutGlobalScope(SignedInScope::class)
            ->ofRecordIds($type, $ids));
    }

    /**
     * These exact assignments that still exist, keyed by assignment id.
     *
     * @param  list<string>  $ids
     * @return AssignmentRecordResolver<array<string, Assignment>>
     */
    protected static function scopeAssignmentsFor(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readAssignmentsFor($query, $ids));
    }

    /**
     * @param  JournalBuilder<AssignmentRecord>  $query
     * @param  list<string>  $ids
     * @return array<string, Assignment>
     */
    private static function readAssignmentsFor(JournalBuilder $query, array $ids): array
    {
        return $query
            ->withoutGlobalScope(SignedInScope::class)
            ->whereKey($ids)
            ->get()
            ->mapWithKeys(fn (AssignmentRecord $assignment) => [$assignment->id => $assignment->to_assignment])
            ->all();
    }

    /**
     * The record's assignment.
     *
     * @return ScopedRecordSelection<AssignmentRecord>
     */
    protected static function scopeForRecord(RecordIdentity $record): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forRecord($record));
    }

    /**
     * The assignments of any of these records, oldest first, at most this many.
     *
     * @param  array<string, list<string>>  $idsByType
     * @return ScopedRecordSelection<AssignmentRecord>
     */
    protected static function scopeForAnyRecordsOldest(array $idsByType, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAnyRecords($idsByType)->limit($limit)->oldestFirst());
    }

    /**
     * The ids of the records of this type the holder holds or shares, by id, after this one when given, at most this many.
     *
     * @param  array<string, Builder<*>>  $shared
     * @return AssignmentRecordResolver<list<string>>
     */
    protected static function scopeHeldOrSharedRecordIds(
        AssigneeIdentity $holder,
        array $shared,
        string $type,
        string|null $after,
        int $limit,
    ): self {
        return self::reading(
            static fn (JournalBuilder $query) => self::readHeldOrSharedRecordIds($query, $holder, $shared, $type, $after, $limit),
        );
    }

    /**
     * @param  JournalBuilder<AssignmentRecord>  $query
     * @param  array<string, Builder<*>>  $shared
     * @return list<string>
     */
    private static function readHeldOrSharedRecordIds(
        JournalBuilder $query,
        AssigneeIdentity $holder,
        array $shared,
        string $type,
        string|null $after,
        int $limit,
    ): array {
        $ordered = $query->heldOrShared($holder, $shared)->withRecordType($type)->byRecordId()->limit($limit);

        return self::idsAfter($ordered, $after);
    }

    /**
     * The record ids the ordered query reads, past this record id when one is given.
     *
     * @param  JournalBuilder<AssignmentRecord>  $ordered
     * @return list<string>
     */
    private static function idsAfter(JournalBuilder $ordered, string|null $after): array
    {
        if ($after !== null) {
            $ordered->recordAfter($after);
        }

        $ids = $ordered->pluck('record_id')->map(static fn (mixed $id) => (string) $id);

        return array_values($ids->all());
    }

    /**
     * Every assignment the holder holds, oldest first, for its retirement.
     *
     * @return ScopedRecordSelection<AssignmentRecord>
     */
    protected static function scopeHeldForRetirement(AssigneeIdentity $holder): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->heldForRetirement($holder)->oldestFirst());
    }
}
