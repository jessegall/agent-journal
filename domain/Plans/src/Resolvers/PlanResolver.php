<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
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
 * @implements SubjectResolver<Plan>
 *
 * @method static PlanResolver<Plan> & RecordResolver<Plan> oneById(string $id)
 * @method static PlanResolver<Option<Plan>> & OptionResolver<Plan> optionalById(string $id)
 * @method static PlanResolver<Collection<int, Plan>> & CollectionResolver<Plan> manyById(string ...$ids)
 * @method static PlanResolver<LengthAwarePaginator<int, Plan>> & PaginatorResolver<Plan> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecords<Plan, PlanResolver<Plan> & RecordResolver<Plan>, PlanResolver<Option<Plan>> & OptionResolver<Plan>, PlanResolver<Collection<int, Plan>> & CollectionResolver<Plan>, PlanResolver<LengthAwarePaginator<int, Plan>> & PaginatorResolver<Plan>> structure(string $planId)
 * @method static PlanResolver<Plan> lockedForChange(string $planId)
 * @method static ScopedRecords<Plan, PlanResolver<Plan> & RecordResolver<Plan>, PlanResolver<Option<Plan>> & OptionResolver<Plan>, PlanResolver<Collection<int, Plan>> & CollectionResolver<Plan>, PlanResolver<LengthAwarePaginator<int, Plan>> & PaginatorResolver<Plan>> numbered(int $number)
 * @method static PlanResolver<bool> existsWithId(string $id)
 * @method static ScopedRecords<Plan, PlanResolver<Plan> & RecordResolver<Plan>, PlanResolver<Option<Plan>> & OptionResolver<Plan>, PlanResolver<Collection<int, Plan>> & CollectionResolver<Plan>, PlanResolver<LengthAwarePaginator<int, Plan>> & PaginatorResolver<Plan>> startedAmong(list<string> $ids)
 * @method static ScopedRecords<Plan, PlanResolver<Plan> & RecordResolver<Plan>, PlanResolver<Option<Plan>> & OptionResolver<Plan>, PlanResolver<Collection<int, Plan>> & CollectionResolver<Plan>, PlanResolver<LengthAwarePaginator<int, Plan>> & PaginatorResolver<Plan>> listedPage(string|null $search, list<PlanStatus> $states, Option<string> $focused, int $page, int $size)
 * @method static PlanResolver<int> countListed(string|null $search, list<PlanStatus> $states)
 * @method static ScopedRecords<Plan, PlanResolver<Plan> & RecordResolver<Plan>, PlanResolver<Option<Plan>> & OptionResolver<Plan>, PlanResolver<Collection<int, Plan>> & CollectionResolver<Plan>, PlanResolver<LengthAwarePaginator<int, Plan>> & PaginatorResolver<Plan>> heldPage(list<string> $ids, string|null $search, list<PlanStatus> $states, Option<string> $focused, int $page, int $size)
 * @method static PlanResolver<int> countHeld(list<string> $ids, string|null $search, list<PlanStatus> $states)
 * @method static PlanResolver<bool> isListed(string $id, string|null $search)
 * @method static ScopedRecords<Plan, PlanResolver<Plan> & RecordResolver<Plan>, PlanResolver<Option<Plan>> & OptionResolver<Plan>, PlanResolver<Collection<int, Plan>> & CollectionResolver<Plan>, PlanResolver<LengthAwarePaginator<int, Plan>> & PaginatorResolver<Plan>> keyShared(string $id)
 * @method static PlanResolver<list<string>> existingIdsAmong(list<string> $ids)
 * @method static ScopedRecords<Plan, PlanResolver<Plan> & RecordResolver<Plan>, PlanResolver<Option<Plan>> & OptionResolver<Plan>, PlanResolver<Collection<int, Plan>> & CollectionResolver<Plan>, PlanResolver<LengthAwarePaginator<int, Plan>> & PaginatorResolver<Plan>> shareCardsAmong(list<string> $ids, list<string> $columns)
 */
class PlanResolver extends ModelResolver implements SubjectResolver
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
    protected static function scopeLockedForChange(string $planId): self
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
    protected static function scopeExistsWithId(string $id): self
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
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->amongIds($ids)
            ->inStates([PlanStatus::Started])
            ->oldestFirst());
    }

    /**
     * One page of the plans that match the search and states, the focused plan first.
     *
     * @param  list<PlanStatus>  $states
     * @param  Option<string>  $focused
     * @return ScopedRecords<Plan, PlanResolver<Plan> & RecordResolver<Plan>, PlanResolver<Option<Plan>> & OptionResolver<Plan>, PlanResolver<Collection<int, Plan>> & CollectionResolver<Plan>, PlanResolver<LengthAwarePaginator<int, Plan>> & PaginatorResolver<Plan>>
     */
    protected static function scopeListedPage(
        string|null $search,
        array $states,
        Option $focused,
        int $page,
        int $size,
    ): ScopedRecords {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->matching($search)
            ->inStates($states)
            ->listOrder($focused)
            ->forPage($page, $size));
    }

    /**
     * How many plans match the search and states.
     *
     * @param  list<PlanStatus>  $states
     * @return PlanResolver<int>
     */
    protected static function scopeCountListed(string|null $search, array $states): self
    {
        return new self(static fn (JournalBuilder $query) => self::readCountListed($query, $search, $states));
    }

    /**
     * @param  JournalBuilder<Plan>  $query
     * @param  list<PlanStatus>  $states
     */
    private static function readCountListed(JournalBuilder $query, string|null $search, array $states): int
    {
        return $query->matching($search)->inStates($states)->count();
    }

    /**
     * One page of these held plans that match the search and states, the focused plan first.
     *
     * @param  list<string>  $ids
     * @param  list<PlanStatus>  $states
     * @param  Option<string>  $focused
     * @return ScopedRecords<Plan, PlanResolver<Plan> & RecordResolver<Plan>, PlanResolver<Option<Plan>> & OptionResolver<Plan>, PlanResolver<Collection<int, Plan>> & CollectionResolver<Plan>, PlanResolver<LengthAwarePaginator<int, Plan>> & PaginatorResolver<Plan>>
     */
    protected static function scopeHeldPage(
        array $ids,
        string|null $search,
        array $states,
        Option $focused,
        int $page,
        int $size,
    ): ScopedRecords {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->amongIds($ids)
            ->matching($search)
            ->inStates($states)
            ->listOrder($focused)
            ->forPage($page, $size));
    }

    /**
     * How many of these held plans match the search and states.
     *
     * @param  list<string>  $ids
     * @param  list<PlanStatus>  $states
     * @return PlanResolver<int>
     */
    protected static function scopeCountHeld(array $ids, string|null $search, array $states): self
    {
        return new self(static fn (JournalBuilder $query) => self::readCountHeld($query, $ids, $search, $states));
    }

    /**
     * @param  JournalBuilder<Plan>  $query
     * @param  list<string>  $ids
     * @param  list<PlanStatus>  $states
     */
    private static function readCountHeld(JournalBuilder $query, array $ids, string|null $search, array $states): int
    {
        return $query->amongIds($ids)->matching($search)->inStates($states)->count();
    }

    /**
     * Whether the plan matches the search.
     *
     * @return PlanResolver<bool>
     */
    protected static function scopeIsListed(string $id, string|null $search): self
    {
        return new self(static fn (JournalBuilder $query) => self::readIsListed($query, $id, $search));
    }

    /**
     * @param  JournalBuilder<Plan>  $query
     */
    private static function readIsListed(JournalBuilder $query, string $id, string|null $search): bool
    {
        return $query->matching($search)->whereKey($id)->exists();
    }

    /**
     * The plan read under a key share lock, so it cannot be deleted while it is assigned.
     *
     * @return ScopedRecords<Plan, PlanResolver<Plan> & RecordResolver<Plan>, PlanResolver<Option<Plan>> & OptionResolver<Plan>, PlanResolver<Collection<int, Plan>> & CollectionResolver<Plan>, PlanResolver<LengthAwarePaginator<int, Plan>> & PaginatorResolver<Plan>>
     */
    protected static function scopeKeyShared(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id)->lock('for key share'));
    }

    /**
     * Which of these ids name a plan.
     *
     * @param  list<string>  $ids
     * @return PlanResolver<list<string>>
     */
    protected static function scopeExistingIdsAmong(array $ids): self
    {
        return new self(static fn (JournalBuilder $query) => self::readExistingIdsAmong($query, $ids));
    }

    /**
     * @param  JournalBuilder<Plan>  $query
     * @param  list<string>  $ids
     * @return list<string>
     */
    private static function readExistingIdsAmong(JournalBuilder $query, array $ids): array
    {
        $foundIds = $query->whereKey($ids)->pluck('id')->all();

        return self::idsOf($foundIds);
    }

    /**
     * These plans with only the columns their share cards show.
     *
     * @param  list<string>  $ids
     * @param  list<string>  $columns
     * @return ScopedRecords<Plan, PlanResolver<Plan> & RecordResolver<Plan>, PlanResolver<Option<Plan>> & OptionResolver<Plan>, PlanResolver<Collection<int, Plan>> & CollectionResolver<Plan>, PlanResolver<LengthAwarePaginator<int, Plan>> & PaginatorResolver<Plan>>
     */
    protected static function scopeShareCardsAmong(array $ids, array $columns): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($ids)->select($columns));
    }
}
