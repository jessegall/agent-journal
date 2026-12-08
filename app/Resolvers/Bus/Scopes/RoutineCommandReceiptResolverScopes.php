<?php

declare(strict_types=1);

namespace App\Resolvers\Bus\Scopes;

use App\Bus\Routines\ActionIdentity;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of RoutineCommandReceiptResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait RoutineCommandReceiptResolverScopes
{
    /**
     * Reads identity (ActionIdentity) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FOR_IDENTITY = self::scopeForIdentity(...);

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeForIdentity(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActionIdentity $identity) => $query->forIdentity($identity), $input->identity);
    }
}
