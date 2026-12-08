<?php

declare(strict_types=1);

namespace App\Resolvers\Projects\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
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

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInProject(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->inProject($projectId), $input->projectId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNewestFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeRetained(InputProxy $input): ClosureScope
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

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeRemoving(InputProxy $input): ClosureScope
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
}
