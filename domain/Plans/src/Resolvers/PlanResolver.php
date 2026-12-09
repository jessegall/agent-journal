<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\IdList;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Exceptions\PlanMissing;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\Concerns\PlanResolverIdeSupport;
use Domain\Plans\Resolvers\Scopes\PlanResolverScopes;

/**
 * The Plan records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Plan>
 */
class PlanResolver extends ModelResolver
{
    use PlanResolverIdeSupport;
    use PlanResolverScopes;

    protected static function missing(string $id): PlanMissing
    {
        return PlanMissing::withId($id);
    }

    /**
     * These plans with only the columns their share cards show.
     *
     * @param  string|list<string>  ...$ids
     * @param  list<string>  $columns
     * @return ScopedRecordSelection<Plan>
     */
    public static function amongWithColumns(array $columns, array|string ...$ids): ScopedRecordSelection
    {
        $flatIds = IdList::flatten($ids);

        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($flatIds)->select($columns));
    }

    /**
     * The plan with this journal number.
     *
     * @return ScopedRecordSelection<Plan>
     */
    public static function numbered(int $number): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->numberedInJournal($number));
    }

    /**
     * The started plans among these, oldest first.
     *
     * @param  string|list<string>  ...$ids
     * @return ScopedRecordSelection<Plan>
     */
    public static function startedAmong(array|string ...$ids): ScopedRecordSelection
    {
        $flatIds = IdList::flatten($ids);

        return self::withScope(static fn (JournalBuilder $query) => $query
            ->amongIds($flatIds)
            ->inStates([PlanStatus::Started])
            ->oldestFirst());
    }
}
