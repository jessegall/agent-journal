<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Exceptions\PlanMissing;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\Scopes\PlanResolverScopes;
use Illuminate\Support\Collection;
use PhpOption\Option;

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
    use PlanResolverScopes;

    /**
     * @return class-string<Plan>
     */
    public static function modelClass(): string
    {
        return Plan::class;
    }

    /**
     * The Plan of the id; a missing one is refused by name.
     *
     * @return PlanResolver<Plan>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Plan of the id, or none.
     *
     * @return PlanResolver<Option<Plan>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Plan of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return PlanResolver<Collection<int, Plan>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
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
    public static function numbered(int $number): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->numberedInJournal($number));
    }

    /**
     * The started plans among these, oldest first.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<Plan>
     */
    public static function startedAmong(array $ids): ScopedRecordSelection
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
    public static function listedPage(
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
    public static function countListed(string|null $search, array $states): self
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
    public static function heldPage(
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
    public static function countHeld(array $ids, string|null $search, array $states): self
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
    public static function isListed(string $id, string|null $search = null): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsListed($query, $id, $search));
    }

    /**
     * @param  JournalBuilder<Plan>  $query
     */
    private static function readIsListed(JournalBuilder $query, string $id, string|null $search = null): bool
    {
        return $query->matching($search)->whereKey($id)->exists();
    }

    /**
     * Which of these ids name a plan.
     *
     * @param  list<string>  $ids
     * @return PlanResolver<list<string>>
     */
    public static function existingIdsAmong(array $ids): self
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
    public static function amongWithColumns(array $ids, array $columns): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($ids)->select($columns));
    }
}
