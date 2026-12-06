<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Exceptions\PlanUnderReview;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\Generated\PlanResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Plan records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in PlanResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<Plan>
 *
 * @method static ScopedRecords<Plan, PlanResolver<Plan> & RecordResolver<Plan>, PlanResolver<Option<Plan>> & OptionResolver<Plan>, PlanResolver<Collection<int, Plan>> & CollectionResolver<Plan>, PlanResolver<LengthAwarePaginator<int, Plan>> & PaginatorResolver<Plan>> structure(string $planId)
 * @method static ScopedRecords<Plan, PlanResolver<Plan> & RecordResolver<Plan>, PlanResolver<Option<Plan>> & OptionResolver<Plan>, PlanResolver<Collection<int, Plan>> & CollectionResolver<Plan>, PlanResolver<LengthAwarePaginator<int, Plan>> & PaginatorResolver<Plan>> numbered(int $number)
 * @method static ScopedRecords<Plan, PlanResolver<Plan> & RecordResolver<Plan>, PlanResolver<Option<Plan>> & OptionResolver<Plan>, PlanResolver<Collection<int, Plan>> & CollectionResolver<Plan>, PlanResolver<LengthAwarePaginator<int, Plan>> & PaginatorResolver<Plan>> startedAmong(list<string> $ids)
 */
class PlanResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use PlanResolverMakers<T>
     */
    use PlanResolverMakers;

    /**
     * Locks a plan's row for update, so its phases and their tasks hold still until the transaction ends. Every change of a plan's membership and every cascade over it takes this lock first; a future move between plans takes both plans' locks in id order.
     *
     * @return ScopedRecords<Plan, PlanResolver<Plan> & RecordResolver<Plan>, PlanResolver<Option<Plan>> & OptionResolver<Plan>, PlanResolver<Collection<int, Plan>> & CollectionResolver<Plan>, PlanResolver<LengthAwarePaginator<int, Plan>> & PaginatorResolver<Plan>>
     */
    protected static function scopeStructure(string $planId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($planId));
    }

    /**
     * Locks the plan as lockStructure does for a change of its content, its phases or its tasks, which a plan under
     * review refuses.
     *
     * @return PlanResolver<Plan>
     *
     * @throws PlanUnderReview
     */
    public static function lockedForChange(string $planId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedForChange($query, $planId));
    }

    /**
     * @param  JournalBuilder<Plan>  $query
     *
     * @throws PlanUnderReview
     */
    private static function readLockedForChange(JournalBuilder $query, string $planId): Plan
    {
        $plan = $query->locked()->findOrFail($planId);
        $plan->assertNotUnderReview();

        return $plan;
    }

    /**
     * The plan with this journal number.
     *
     * @return ScopedRecords<Plan, PlanResolver<Plan> & RecordResolver<Plan>, PlanResolver<Option<Plan>> & OptionResolver<Plan>, PlanResolver<Collection<int, Plan>> & CollectionResolver<Plan>, PlanResolver<LengthAwarePaginator<int, Plan>> & PaginatorResolver<Plan>>
     */
    protected static function scopeNumbered(int $number): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->numberedInJournal($number));
    }

    /**
     * Whether a plan with this id exists.
     *
     * @return PlanResolver<bool>
     */
    public static function existsWithId(string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readExistsWithId($query, $id));
    }

    /**
     * @param  JournalBuilder<Plan>  $query
     */
    private static function readExistsWithId(JournalBuilder $query, string $id): bool
    {
        return $query->whereKey($id)->exists();
    }

    /**
     * The started plans among these, oldest first.
     *
     * @param  list<string>  $ids
     * @return ScopedRecords<Plan, PlanResolver<Plan> & RecordResolver<Plan>, PlanResolver<Option<Plan>> & OptionResolver<Plan>, PlanResolver<Collection<int, Plan>> & CollectionResolver<Plan>, PlanResolver<LengthAwarePaginator<int, Plan>> & PaginatorResolver<Plan>>
     */
    protected static function scopeStartedAmong(array $ids): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->amongIds($ids)->inStates([PlanStatus::Started])->oldestFirst());
    }
}
