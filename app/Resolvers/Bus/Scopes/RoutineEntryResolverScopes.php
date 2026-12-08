<?php

declare(strict_types=1);

namespace App\Resolvers\Bus\Scopes;

use App\Bus\Routines\HistoryPosition;
use App\Bus\Routines\UndoSelection;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of RoutineEntryResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait RoutineEntryResolverScopes
{
    public const Closure ON_WRITER = self::scopeOnWriter(...);

    /**
     * Reads position (HistoryPosition) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure IN_STREAM_FROM = self::scopeInStreamFrom(...);

    /**
     * Reads selection (UndoSelection) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure INVERSES_BEFORE = self::scopeInversesBefore(...);

    public static function scopeOnWriter(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->onWriter());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeInStreamFrom(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, HistoryPosition $position) => $query->inStreamFrom($position), $input->position);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeInversesBefore(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, UndoSelection $selection) => $query->inversesBefore($selection), $input->selection);
    }
}
