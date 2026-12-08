<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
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

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOnePerPrerequisite(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->onePerPrerequisite());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOnePerDependent(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->onePerDependent());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUnmet(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->unmet());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUnmetDependentIds(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->unmetDependentIds());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOldestFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNewestFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }
}
