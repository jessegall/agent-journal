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
use App\Support\Resolver\ScopedRecordSelection;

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
    use AssignmentRecordResolverIdeSupport;
    use AssignmentRecordResolverScopes;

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

    /**
     * The current assignments of these records of one type, read by a trusted provider path.
     *
     * @param  string|list<string>  ...$ids
     * @return ScopedRecordSelection<AssignmentRecord>
     */
    public static function forRecords(string $type, array|string ...$ids): ScopedRecordSelection
    {
        $flatIds = IdList::flatten($ids);

        return self::withScope(static fn (JournalBuilder $query) => $query
            ->withoutGlobalScope(SignedInScope::class)
            ->ofRecordIds($type, $flatIds));
    }
}
