<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use Domain\Plans\Exceptions\PhaseMissing;
use Domain\Plans\Models\Phase;
use Domain\Plans\Resolvers\Concerns\PhaseResolverIdeSupport;
use Domain\Plans\Resolvers\Scopes\PhaseResolverScopes;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use Carbon\CarbonImmutable;

/**
 * The Phase records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Phase>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static PhaseResolver<Phase> one(string $id)
 * @method static PhaseResolver<Option<Phase>> option(string $id)
 * @method static PhaseResolver<Collection<int, Phase>> collection(string|iterable ...$ids)
 * @method PhaseResolver<T> byId(string $id)
 * @method PhaseResolver<T> byIds(list<string> $ids)
 * @method PhaseResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method PhaseResolver<T> ignoringMissing()
 * @method PhaseResolver<T> holdingTask(string $taskId)
 * @method PhaseResolver<T> holdingAnyTask(string|list<string> ...$ids)
 * @method PhaseResolver<T> ofPlan(string $planId)
 * @method PhaseResolver<T> numbered(int $number)
 * @method PhaseResolver<T> numberedInJournal(int $number)
 * @method PhaseResolver<T> withReference(string|int $reference)
 * @method PhaseResolver<T> oldestFirst()
 * @method PhaseResolver<T> newestFirst()
 * @method PhaseResolver<T> acrossProjects()
 * @method PhaseResolver<T> createdBefore(CarbonImmutable $moment)
 * @method PhaseResolver<T> createdAfter(CarbonImmutable $moment)
 * @method PhaseResolver<T> updatedSince(CarbonImmutable $moment)
 * @method PhaseResolver<T> ofNumberGroup(string $numberGroupId)
 * @method PhaseResolver<T> ofProject(string $projectId)
 */
class PhaseResolver extends ModelResolver
{
    /**
     * @return class-string<Phase>
     */
    public static function modelClass(): string
    {
        return Phase::class;
    }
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
}
