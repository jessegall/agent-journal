<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\AssignmentRecord;
use App\Records\Support\Eloquent\SignedInScope;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Records\Generated\AssignmentRecordResolverMakers;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\Assignment;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The AssignmentRecord records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in AssignmentRecordResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<AssignmentRecord>
 *
 * @method static AssignmentRecordResolver<AssignmentRecord> & RecordResolver<AssignmentRecord> oneById(string $id)
 * @method static AssignmentRecordResolver<Option<AssignmentRecord>> & OptionResolver<AssignmentRecord> optionalById(string $id)
 * @method static AssignmentRecordResolver<Collection<int, AssignmentRecord>> & CollectionResolver<AssignmentRecord> manyById(string ...$ids)
 * @method static AssignmentRecordResolver<LengthAwarePaginator<int, AssignmentRecord>> & PaginatorResolver<AssignmentRecord> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<AssignmentRecord, AssignmentRecordResolver<AssignmentRecord> & RecordResolver<AssignmentRecord>, AssignmentRecordResolver<Option<AssignmentRecord>> & OptionResolver<AssignmentRecord>, AssignmentRecordResolver<Collection<int, AssignmentRecord>> & CollectionResolver<AssignmentRecord>, AssignmentRecordResolver<LengthAwarePaginator<int, AssignmentRecord>> & PaginatorResolver<AssignmentRecord>> forRecords(string $type, list<string> $ids)
 * @method static AssignmentRecordResolver<array<string, AssigneeIdentity>> holdersFor(list<string> $ids)
 * @method static AssignmentRecordResolver<array<string, Assignment>> assignmentsFor(list<string> $ids)
 * @method static ScopedRecordSelection<AssignmentRecord, AssignmentRecordResolver<AssignmentRecord> & RecordResolver<AssignmentRecord>, AssignmentRecordResolver<Option<AssignmentRecord>> & OptionResolver<AssignmentRecord>, AssignmentRecordResolver<Collection<int, AssignmentRecord>> & CollectionResolver<AssignmentRecord>, AssignmentRecordResolver<LengthAwarePaginator<int, AssignmentRecord>> & PaginatorResolver<AssignmentRecord>> forRecord(RecordIdentity $record)
 * @method static ScopedRecordSelection<AssignmentRecord, AssignmentRecordResolver<AssignmentRecord> & RecordResolver<AssignmentRecord>, AssignmentRecordResolver<Option<AssignmentRecord>> & OptionResolver<AssignmentRecord>, AssignmentRecordResolver<Collection<int, AssignmentRecord>> & CollectionResolver<AssignmentRecord>, AssignmentRecordResolver<LengthAwarePaginator<int, AssignmentRecord>> & PaginatorResolver<AssignmentRecord>> forAnyRecordsOldest(array<string, list<string>> $idsByType, int $limit)
 * @method static AssignmentRecordResolver<list<string>> heldOrSharedRecordIds(AssigneeIdentity $holder, array<string, Builder<*>> $shared, string $type, string|null $after, int $limit)
 * @method static ScopedRecordSelection<AssignmentRecord, AssignmentRecordResolver<AssignmentRecord> & RecordResolver<AssignmentRecord>, AssignmentRecordResolver<Option<AssignmentRecord>> & OptionResolver<AssignmentRecord>, AssignmentRecordResolver<Collection<int, AssignmentRecord>> & CollectionResolver<AssignmentRecord>, AssignmentRecordResolver<LengthAwarePaginator<int, AssignmentRecord>> & PaginatorResolver<AssignmentRecord>> heldForRetirement(AssigneeIdentity $holder)
 */
class AssignmentRecordResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use AssignmentRecordResolverMakers<T>
     */
    use AssignmentRecordResolverMakers;

    /**
     * The current assignments of these records of one type, read by a trusted provider path.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<AssignmentRecord, AssignmentRecordResolver<AssignmentRecord> & RecordResolver<AssignmentRecord>, AssignmentRecordResolver<Option<AssignmentRecord>> & OptionResolver<AssignmentRecord>, AssignmentRecordResolver<Collection<int, AssignmentRecord>> & CollectionResolver<AssignmentRecord>, AssignmentRecordResolver<LengthAwarePaginator<int, AssignmentRecord>> & PaginatorResolver<AssignmentRecord>>
     */
    protected static function scopeForRecords(string $type, array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->withoutGlobalScope(SignedInScope::class)
            ->ofRecordIds($type, $ids));
    }

    /**
     * The current holder of each of these exact assignments that still exists, keyed by assignment id.
     *
     * @param  list<string>  $ids
     * @return AssignmentRecordResolver<array<string, AssigneeIdentity>>
     */
    protected static function scopeHoldersFor(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readHoldersFor($query, $ids));
    }

    /**
     * @param  JournalBuilder<AssignmentRecord>  $query
     * @param  list<string>  $ids
     * @return array<string, AssigneeIdentity>
     */
    private static function readHoldersFor(JournalBuilder $query, array $ids): array
    {
        return $query
            ->withoutGlobalScope(SignedInScope::class)
            ->whereKey($ids)
            ->get()
            ->mapWithKeys(fn (AssignmentRecord $assignment) => [$assignment->id => $assignment->to_assignment->holder()])
            ->all();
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
     * @return ScopedRecordSelection<AssignmentRecord, AssignmentRecordResolver<AssignmentRecord> & RecordResolver<AssignmentRecord>, AssignmentRecordResolver<Option<AssignmentRecord>> & OptionResolver<AssignmentRecord>, AssignmentRecordResolver<Collection<int, AssignmentRecord>> & CollectionResolver<AssignmentRecord>, AssignmentRecordResolver<LengthAwarePaginator<int, AssignmentRecord>> & PaginatorResolver<AssignmentRecord>>
     */
    protected static function scopeForRecord(RecordIdentity $record): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forRecord($record));
    }

    /**
     * The assignments of any of these records, oldest first, at most this many.
     *
     * @param  array<string, list<string>>  $idsByType
     * @return ScopedRecordSelection<AssignmentRecord, AssignmentRecordResolver<AssignmentRecord> & RecordResolver<AssignmentRecord>, AssignmentRecordResolver<Option<AssignmentRecord>> & OptionResolver<AssignmentRecord>, AssignmentRecordResolver<Collection<int, AssignmentRecord>> & CollectionResolver<AssignmentRecord>, AssignmentRecordResolver<LengthAwarePaginator<int, AssignmentRecord>> & PaginatorResolver<AssignmentRecord>>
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
     * @return ScopedRecordSelection<AssignmentRecord, AssignmentRecordResolver<AssignmentRecord> & RecordResolver<AssignmentRecord>, AssignmentRecordResolver<Option<AssignmentRecord>> & OptionResolver<AssignmentRecord>, AssignmentRecordResolver<Collection<int, AssignmentRecord>> & CollectionResolver<AssignmentRecord>, AssignmentRecordResolver<LengthAwarePaginator<int, AssignmentRecord>> & PaginatorResolver<AssignmentRecord>>
     */
    protected static function scopeHeldForRetirement(AssigneeIdentity $holder): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->heldForRetirement($holder)->oldestFirst());
    }
}
