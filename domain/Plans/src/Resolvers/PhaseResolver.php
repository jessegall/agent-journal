<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\IdList;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Plans\Exceptions\PhaseMissing;
use Domain\Plans\Models\Phase;
use Domain\Plans\Resolvers\Concerns\PhaseResolverIdeSupport;
use Domain\Plans\Resolvers\Scopes\PhaseResolverScopes;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * The Phase records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Phase>
 */
class PhaseResolver extends ModelResolver
{
    use PhaseResolverIdeSupport;
    use PhaseResolverScopes;

    protected static function missing(string $id): PhaseMissing
    {
        return PhaseMissing::withId($id);
    }

    /**
     * At most limit of the plan's phases after the phase numbered after, in the plan's order, with their tallies.
     *
     * @return PhaseResolver<EloquentCollection<int, Phase>>
     */
    public static function headingsIn(string $planId, int $after, int $limit): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readHeadingsIn($query, $planId, $after, $limit));
    }

    /**
     * @param  JournalBuilder<Phase>  $query
     * @return EloquentCollection<int, Phase>
     */
    private static function readHeadingsIn(
        JournalBuilder $query,
        string $planId,
        int $after,
        int $limit,
    ): EloquentCollection {
        return $query->ofPlan($planId)->numberedAfter($after)->inNumberOrder()->limit($limit)->get();
    }

    /**
     * The phases that hold any of these tasks, with their tasks.
     *
     * @param  string|list<string>  ...$ids
     * @return ScopedRecordSelection<Phase>
     */
    public static function holdingAnyTask(array|string ...$ids): ScopedRecordSelection
    {
        $flatIds = IdList::flatten($ids);

        return self::withScope(static fn (JournalBuilder $query) => $query->holdingAnyTask($flatIds)->with('phaseTasks'));
    }
}
