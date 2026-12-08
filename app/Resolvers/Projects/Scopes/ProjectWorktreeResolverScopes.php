<?php

declare(strict_types=1);

namespace App\Resolvers\Projects\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ProjectWorktreeResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ProjectWorktreeResolverScopes
{
    public const Closure IN_PROJECT = self::scopeInProject(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure RETAINED = self::scopeRetained(...);

    public const Closure OF_AGENT_IN = self::scopeOfAgentIn(...);

    public const Closure REMOVING = self::scopeRemoving(...);

    public const Closure FOR_OPERATION = self::scopeForOperation(...);

    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure WITH_ID = self::scopeWithId(...);

    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInProject(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->inProject($projectId), $input->projectId);
    }

    public static function scopeNewestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    public static function scopeRetained(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->retained());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfAgentIn(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId, string $agentId) => $query->ofAgentIn($projectId, $agentId), $input->projectId, $input->agentId);
    }

    public static function scopeRemoving(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->removing());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeForOperation(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $operationId) => $query->forOperation($operationId), $input->operationId);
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

    public static function scopeOldestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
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
