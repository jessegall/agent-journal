<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Plans\Exceptions\PlanMissing;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\Concerns\PlanResolverIdeSupport;
use Domain\Plans\Resolvers\Scopes\PlanResolverScopes;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use Domain\Plans\Dtos\Support\PlanListQuery;
use Carbon\CarbonImmutable;

/**
 * The Plan records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Plan>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static PlanResolver<Plan> one(string $id)
 * @method static PlanResolver<Option<Plan>> option(string $id)
 * @method static PlanResolver<Collection<int, Plan>> collection(string|iterable ...$ids)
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
    protected static function missing(string $id): PlanMissing
    {
        return PlanMissing::withId($id);
    }
}
