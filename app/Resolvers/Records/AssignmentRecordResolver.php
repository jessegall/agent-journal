<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Models\Support\JournalBuilder;
use App\Records\Models\AssignmentRecord;
use App\Records\Models\Support\SignedInScope;
use App\Resolvers\Records\Scopes\AssignmentRecordResolverScopes;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\Assignment;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The AssignmentRecord records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, AssignmentRecord>
 */
class AssignmentRecordResolver extends ModelResolver
{
    use AssignmentRecordResolverScopes;

    /**
     * @return class-string<AssignmentRecord>
     */
    public static function modelClass(): string
    {
        return AssignmentRecord::class;
    }

    /**
     * The AssignmentRecord of the id; a missing one is refused by name.
     *
     * @return AssignmentRecordResolver<AssignmentRecord>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The AssignmentRecord of the id, or none.
     *
     * @return AssignmentRecordResolver<Option<AssignmentRecord>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every AssignmentRecord of the ids, in key order; a missing one is refused by name.
     *
     * @return AssignmentRecordResolver<Collection<int, AssignmentRecord>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The current assignments of these records of one type, read by a trusted provider path.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<AssignmentRecord>
     */
    public static function forRecords(string $type, array $ids): ScopedRecordSelection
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
    public static function assignmentsFor(array $ids): self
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
    public static function forRecord(RecordIdentity $record): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forRecord($record));
    }

    /**
     * The assignments of any of these records, oldest first, at most this many.
     *
     * @param  array<string, list<string>>  $idsByType
     * @return ScopedRecordSelection<AssignmentRecord>
     */
    public static function forAnyRecordsOldest(array $idsByType, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAnyRecords($idsByType)->limit($limit)->oldestFirst());
    }

    /**
     * The ids of the records of this type the holder holds or shares, by id, after this one when given, at most this many.
     *
     * @param  array<string, Builder<*>>  $shared
     * @return AssignmentRecordResolver<list<string>>
     */
    public static function heldOrSharedRecordIds(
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
    private static function idsAfter(JournalBuilder $ordered, string|null $after = null): array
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
    public static function heldForRetirement(AssigneeIdentity $holder): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->heldForRetirement($holder)->oldestFirst());
    }
}
