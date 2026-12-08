<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of TaskDependencyResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait TaskDependencyResolverScopes
{
    public const Closure OF_DEPENDENTS = self::scopeOfDependents(...);

    public const Closure ON_PREREQUISITE = self::scopeOnPrerequisite(...);

    public const Closure ONE_PER_PREREQUISITE = self::scopeOnePerPrerequisite(...);

    public const Closure ONE_PER_DEPENDENT = self::scopeOnePerDependent(...);

    public const Closure UNMET = self::scopeUnmet(...);

    public const Closure UNMET_DEPENDENT_IDS = self::scopeUnmetDependentIds(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure WITH_ID = self::scopeWithId(...);

    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfDependents(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $ids) => $query->ofDependents($ids), $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOnPrerequisite(InputProxy $input): ClosureScope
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
     * @param  InputProxy<object>  $input
     */
    public static function scopeCreatedBefore(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $input->moment);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeCreatedAfter(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $input->moment);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithId(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string $ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUpdatedSince(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }
}
