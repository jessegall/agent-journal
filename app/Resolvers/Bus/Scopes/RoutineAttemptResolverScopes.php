<?php

declare(strict_types=1);

namespace App\Resolvers\Bus\Scopes;

use App\Bus\Routines\AttemptSelection;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of RoutineAttemptResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait RoutineAttemptResolverScopes
{
    public const Closure FOR_ATTEMPT = self::scopeForAttempt(...);

    public const Closure UNRESOLVED_FOR = self::scopeUnresolvedFor(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeForAttempt(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, AttemptSelection $selection) => $query->forAttempt($selection), $input->selection);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUnresolvedFor(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $entryId) => $query->unresolvedFor($entryId), $input->entryId);
    }
}
