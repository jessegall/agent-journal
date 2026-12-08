<?php

declare(strict_types=1);

namespace App\Resolvers\Bus\Scopes;

use App\Bus\Routines\HistoryPosition;
use App\Bus\Routines\UndoSelection;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of RoutineEntryResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait RoutineEntryResolverScopes
{
    public const Closure ON_WRITER = self::scopeOnWriter(...);

    public const Closure IN_STREAM_FROM = self::scopeInStreamFrom(...);

    public const Closure INVERSES_BEFORE = self::scopeInversesBefore(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOnWriter(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->onWriter());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInStreamFrom(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, HistoryPosition $position) => $query->inStreamFrom($position), $input->position);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInversesBefore(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, UndoSelection $selection) => $query->inversesBefore($selection), $input->selection);
    }
}
