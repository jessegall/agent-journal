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
    use PlanResolverIdeSupport;
    use PlanResolverScopes;

    protected static function missing(string $id): PlanMissing
    {
        return PlanMissing::withId($id);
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
     * @param  string|list<string>  ...$ids
     * @param  list<PlanStatus>  $states
     * @param  Option<string>  $focused
     * @return ScopedRecordSelection<Plan>
     */
    public static function heldPage(
        string|null $search,
        array $states,
        Option $focused,
        int $page,
        int $size,
        array|string ...$ids,
    ): ScopedRecordSelection {
        $flatIds = IdList::flatten($ids);

        return self::withScope(static fn (JournalBuilder $query) => $query
            ->amongIds($flatIds)
            ->matching($search)
            ->inStates($states)
            ->listOrder($focused)
            ->forPage($page, $size));
    }

    /**
     * How many of these held plans match the search and states.
     *
     * @param  string|list<string>  ...$ids
     * @param  list<PlanStatus>  $states
     * @return PlanResolver<int>
     */
    public static function countHeld(string|null $search, array $states, array|string ...$ids): self
    {
        return self::reading(
            static fn (JournalBuilder $query) => self::readCountHeld($query, $search, $states, ...$ids),
        );
    }

    /**
     * @param  JournalBuilder<Plan>  $query
     * @param  string|list<string>  ...$ids
     * @param  list<PlanStatus>  $states
     */
    private static function readCountHeld(
        JournalBuilder $query,
        string|null $search,
        array $states,
        array|string ...$ids,
    ): int {
        $flatIds = IdList::flatten($ids);

        return $query->amongIds($flatIds)->matching($search)->inStates($states)->count();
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
     * @param  string|list<string>  ...$ids
     * @return PlanResolver<list<string>>
     */
    public static function existingIdsAmong(array|string ...$ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readExistingIdsAmong($query, ...$ids));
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
