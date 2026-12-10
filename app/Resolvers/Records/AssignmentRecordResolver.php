<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Models\Support\JournalBuilder;
use App\Records\Models\AssignmentRecord;
use App\Records\Models\Support\SignedInScope;
use App\Resolvers\Records\Concerns\AssignmentRecordResolverIdeSupport;
use App\Resolvers\Records\Scopes\AssignmentRecordResolverScopes;
use App\Support\Assign\Assignment;
use App\Support\IdList;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Data\RecordIdentity;
use App\Support\Assign\AssigneeIdentity;
use App\Support\IdListPage;

/**
 * The AssignmentRecord records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, AssignmentRecord>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static AssignmentRecordResolver<AssignmentRecord> one(string $id)
 * @method static AssignmentRecordResolver<Option<AssignmentRecord>> option(string $id)
 * @method static AssignmentRecordResolver<Collection<int, AssignmentRecord>> collection(string|iterable ...$ids)
 * @method AssignmentRecordResolver<T> byId(string $id)
 * @method AssignmentRecordResolver<T> byIds(list<string> $ids)
 * @method AssignmentRecordResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method AssignmentRecordResolver<T> ignoringMissing()
 * @method AssignmentRecordResolver<T> forRecord(RecordIdentity $record)
 * @method AssignmentRecordResolver<T> heldForRetirement(AssigneeIdentity $holder)
 * @method AssignmentRecordResolver<T> heldOrSharedOnPage(AssigneeIdentity $holder, array $shared, string $recordType, IdListPage $page)
 * @method AssignmentRecordResolver<T> ofAnyRecordsOldest(array $idsByType, int $limit)
 * @method AssignmentRecordResolver<T> oldestFirst()
 * @method AssignmentRecordResolver<T> newestFirst()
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
