<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * The scopes of RuleProposalResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait RuleProposalResolverScopes
{
    public const Closure REQUESTED_BY = self::scopeRequestedBy(...);

    public const Closure OF_SHELL_REQUEST = self::scopeOfShellRequest(...);

    public const Closure WITH_ANY_STATE = self::scopeWithAnyState(...);

    public const Closure ACROSS_PROJECTS = self::scopeAcrossProjects(...);

    public const Closure IN_PROJECT = self::scopeInProject(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeRequestedBy(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $author, string $requestId) => $query->requestedBy($author, $requestId), $input->author, $input->requestId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfShellRequest(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $requestId) => $query->ofShellRequest($requestId), $input->requestId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithAnyState(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|Builder|Closure $states) => $query->withAnyState($states), $input->states);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAcrossProjects(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossProjects());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInProject(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->inProject($projectId), $input->projectId);
    }
}
