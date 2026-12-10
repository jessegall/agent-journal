<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Records;

use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Records\Models\AssignmentRecord;
use App\Deprecated\Records\Models\Support\SignedInScope;
use App\Deprecated\Support\Assign\AssigneeIdentity;
use App\Deprecated\Support\Assign\Assignment;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\IdList;
use App\Deprecated\Support\IdListPage;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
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
 * Written by php tools/refactor resolver-methods:
 *
 * @method AssignmentRecordResolver<T> byId(string $id)
 * @method AssignmentRecordResolver<T> byIds(list<string> $ids)
 * @method AssignmentRecordResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method AssignmentRecordResolver<T> ignoringMissing()
 * @method AssignmentRecordResolver<T> forRecord(RecordIdentity $record)
 * @method AssignmentRecordResolver<T> heldForRetirement(AssigneeIdentity $holder)
 * @method AssignmentRecordResolver<T> heldOrSharedOnPage(AssigneeIdentity $holder, array<string, Builder<*>> $shared, string $recordType, IdListPage $page)
 * @method AssignmentRecordResolver<T> ofAnyRecordsOldest(array<string, list<string>> $idsByType, int $limit)
 * @method AssignmentRecordResolver<T> oldestFirst()
 * @method AssignmentRecordResolver<T> newestFirst()
 *
 * @deprecated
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
     * The record of the id; a missing one is refused by name.
     *
     * @return AssignmentRecordResolver<AssignmentRecord>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return AssignmentRecordResolver<Option<AssignmentRecord>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return AssignmentRecordResolver<Collection<int, AssignmentRecord>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return AssignmentRecordResolver<LengthAwarePaginator<int, AssignmentRecord>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }

    /**
     * These exact assignments that still exist, keyed by assignment id.
     *
     * @param  string|list<string>  ...$ids
     * @return AssignmentRecordResolver<array<string, Assignment>>
     */
    public static function assignmentsFor(array|string ...$ids): self
    {
        $flatIds = IdList::flatten($ids);

        return self::reading(static fn (JournalBuilder $query) => self::readAssignmentsFor($query, $flatIds));
    }

    /**
     * @param  JournalBuilder<AssignmentRecord>  $query
     * @param  string|list<string>  ...$ids
     * @return array<string, Assignment>
     */
    private static function readAssignmentsFor(JournalBuilder $query, array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        return $query
            ->withoutGlobalScope(SignedInScope::class)
            ->whereKey($flatIds)
            ->get()
            ->mapWithKeys(fn (AssignmentRecord $assignment) => [$assignment->id => $assignment->to_assignment])
            ->all();
    }
}
