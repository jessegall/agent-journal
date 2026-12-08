<?php

declare(strict_types=1);

namespace App\Resolvers\Bus\Scopes;

use App\Bus\Routines\RoutineScanPage;
use App\Bus\Routines\RoutineSubject;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of RoutineRunResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait RoutineRunResolverScopes
{
    /**
     * Reads subject (RoutineSubject) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FOR_SUBJECT = self::scopeForSubject(...);

    /**
     * Reads page (RoutineScanPage) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure DUE_AFTER = self::scopeDueAfter(...);

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeForSubject(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, RoutineSubject $subject) => $query->forSubject($subject), $input->subject);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeDueAfter(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, RoutineScanPage $page) => $query->dueAfter($page), $input->page);
    }
}
