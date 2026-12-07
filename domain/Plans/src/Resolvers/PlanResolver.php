<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Plans\Enums\PlanStatus;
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
 * @method PlanResolver<Plan> one(string $id)
 * @method PlanResolver<Option<Plan>> option(string $id)
 * @method PlanResolver collection(string ...$ids)
 * @method PlanResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection numbered(int $number)
 * @method ScopedRecordSelection startedAmong(list $ids)
 * @method ScopedRecordSelection listedPage(string|null $search, list $states, Option $focused, int $page, int $size)
 * @method PlanResolver<int> countListed(string|null $search, list $states)
 * @method ScopedRecordSelection heldPage(list $ids, string|null $search, list $states, Option $focused, int $page, int $size)
 * @method PlanResolver<int> countHeld(list $ids, string|null $search, list $states)
 * @method PlanResolver<bool> isListed(string $id, string|null $search)
 * @method PlanResolver<list<string>> existingIdsAmong(list $ids)
 * @method ScopedRecordSelection amongWithColumns(list $ids, list $columns)
 *
 * @phpstan-method PlanResolver<Collection<int, Plan>> collection(string ...$ids)
 * @phpstan-method PlanResolver<LengthAwarePaginator<int, Plan>> paginator(RecordPage $page, string ...$ids)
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

    /**
     * The plan with this journal number.
     *
     * @return ScopedRecordSelection<Plan>
     */
    protected static function scopeNumbered(int $number): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->numberedInJournal($number));
    }

    /**
     * The started plans among these, oldest first.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<Plan>
     */
    protected static function scopeStartedAmong(array $ids): ScopedRecordSelection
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
     * @return ScopedRecordSelection<Plan>
     */
    protected static function scopeListedPage(
        string|null $search,
        array $states,
        Option $focused,
        int $page,
        int $size,
    ): ScopedRecordSelection {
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
        return self::reading(static fn (JournalBuilder $query) => self::readCountListed($query, $search, $states));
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
     * @return ScopedRecordSelection<Plan>
     */
    protected static function scopeHeldPage(
        array $ids,
        string|null $search,
        array $states,
        Option $focused,
        int $page,
        int $size,
    ): ScopedRecordSelection {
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
        return self::reading(static fn (JournalBuilder $query) => self::readCountHeld($query, $ids, $search, $states));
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
        return self::reading(static fn (JournalBuilder $query) => self::readIsListed($query, $id, $search));
    }

    /**
     * @param  JournalBuilder<Plan>  $query
     */
    private static function readIsListed(JournalBuilder $query, string $id, string|null $search): bool
    {
        return $query->matching($search)->whereKey($id)->exists();
    }

    /**
     * Which of these ids name a plan.
     *
     * @param  list<string>  $ids
     * @return PlanResolver<list<string>>
     */
    protected static function scopeExistingIdsAmong(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readExistingIdsAmong($query, $ids));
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
     * @return ScopedRecordSelection<Plan>
     */
    protected static function scopeAmongWithColumns(array $ids, array $columns): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($ids)->select($columns));
    }
}
