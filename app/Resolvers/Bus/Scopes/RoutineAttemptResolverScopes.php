<?php

declare(strict_types=1);

namespace App\Resolvers\Bus\Scopes;

use App\Bus\Routines\AttemptSelection;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of RoutineAttemptResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait RoutineAttemptResolverScopes
{
    /**
     * Reads selection (AttemptSelection) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FOR_ATTEMPT = self::scopeForAttempt(...);

    /**
     * Reads entryId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure UNRESOLVED_FOR = self::scopeUnresolvedFor(...);

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeForAttempt(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, AttemptSelection $selection) => $query->forAttempt($selection), $input->selection);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUnresolvedFor(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $entryId) => $query->unresolvedFor($entryId), $input->entryId);
    }
}
