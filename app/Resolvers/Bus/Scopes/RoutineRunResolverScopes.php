<?php

declare(strict_types=1);

namespace App\Resolvers\Bus\Scopes;

use App\Bus\Routines\RoutineScanPage;
use App\Bus\Routines\RoutineSubject;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of RoutineRunResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait RoutineRunResolverScopes
{
    public const Closure FOR_SUBJECT = self::scopeForSubject(...);

    public const Closure DUE_AFTER = self::scopeDueAfter(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeForSubject(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, RoutineSubject $subject) => $query->forSubject($subject), $input->subject);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeDueAfter(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, RoutineScanPage $page) => $query->dueAfter($page), $input->page);
    }
}
