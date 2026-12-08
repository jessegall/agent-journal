<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\IdListPage;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of TaskDependencyResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait TaskDependencyResolverScopes
{
    /**
     * Reads ids (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_DEPENDENTS = self::scopeOfDependents(...);

    /**
     * Reads ids (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WALKED_FROM = self::scopeWalkedFrom(...);

    /**
     * Reads ids (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure BETWEEN = self::scopeBetween(...);

    /**
     * Reads prerequisiteId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure ON_PREREQUISITE = self::scopeOnPrerequisite(...);

    public const Closure ONE_PER_PREREQUISITE = self::scopeOnePerPrerequisite(...);

    public const Closure ONE_PER_DEPENDENT = self::scopeOnePerDependent(...);

    public const Closure UNMET = self::scopeUnmet(...);

    public const Closure UNMET_DEPENDENT_IDS = self::scopeUnmetDependentIds(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    /**
     * Reads ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_ID = self::scopeWithId(...);

    /**
     * Reads page (IdListPage) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure ON_ID_PAGE = self::scopeOnIdPage(...);

    /**
     * Reads limit (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure AT_MOST = self::scopeAtMost(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfDependents(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $ids) => $query->ofDependents($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWalkedFrom(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $ids) => $query->walkedFrom($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeBetween(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $ids) => $query->between($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOnPrerequisite(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $prerequisiteId) => $query->onPrerequisite($prerequisiteId), $input->prerequisiteId);
    }

    public static function scopeOnePerPrerequisite(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->onePerPrerequisite());
    }

    public static function scopeOnePerDependent(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->onePerDependent());
    }

    public static function scopeUnmet(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->unmet());
    }

    public static function scopeUnmetDependentIds(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->unmetDependentIds());
    }

    public static function scopeOldestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    public static function scopeNewestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCreatedBefore(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $input->moment);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCreatedAfter(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $input->moment);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithId(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string $ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOnIdPage(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, IdListPage $page) => $query->onIdPage($page), $input->page);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeAtMost(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->atMost($limit), $input->limit);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUpdatedSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }
}
