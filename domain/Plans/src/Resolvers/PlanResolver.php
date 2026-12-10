<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\Delegates\PaginatorResolver;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Plans\Dtos\Support\PlanListQuery;
use Domain\Plans\Exceptions\PlanMissing;
use Domain\Plans\Models\Plan;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Plan records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Plan>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method PlanResolver<T> byId(string $id)
 * @method PlanResolver<T> byIds(list<string> $ids)
 * @method PlanResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method PlanResolver<T> ignoringMissing()
 * @method PlanResolver<T> shareCardsAmong(string|list<string> ...$ids)
 * @method PlanResolver<T> listedBy(PlanListQuery $list)
 * @method PlanResolver<T> changedBetween(CarbonImmutable $from, CarbonImmutable $until)
 * @method PlanResolver<T> numberedInJournal(int $number)
 * @method PlanResolver<T> withReference(string|int $reference)
 * @method PlanResolver<T> oldestFirst()
 * @method PlanResolver<T> newestFirst()
 * @method PlanResolver<T> acrossProjects()
 * @method PlanResolver<T> createdBefore(CarbonImmutable $moment)
 * @method PlanResolver<T> createdAfter(CarbonImmutable $moment)
 * @method PlanResolver<T> updatedSince(CarbonImmutable $moment)
 * @method PlanResolver<T> ofNumberGroup(string $numberGroupId)
 * @method PlanResolver<T> ofProject(string $projectId)
 *
 * @deprecated
 */
class PlanResolver extends ModelResolver
{
    /**
     * @return class-string<Plan>
     */
    public static function modelClass(): string
    {
        return Plan::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return PlanResolver<Plan>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return PlanResolver<Option<Plan>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return PlanResolver<Collection<int, Plan>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return PlanResolver<LengthAwarePaginator<int, Plan>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }

    /**
     * The refusal of an id no Plan has.
     */
    protected static function missing(string $id): PlanMissing
    {
        return PlanMissing::withId($id);
    }
}
