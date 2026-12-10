<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\Delegates\PaginatorResolver;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Plans\Exceptions\PhaseMissing;
use Domain\Plans\Models\Phase;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Phase records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Phase>
 *
 * Written by php tools/refactor resolver-methods:
 *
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
 *
 * @deprecated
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

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return PhaseResolver<Phase>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return PhaseResolver<Option<Phase>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return PhaseResolver<Collection<int, Phase>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return PhaseResolver<LengthAwarePaginator<int, Phase>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }

    /**
     * The refusal of an id no Phase has.
     */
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
