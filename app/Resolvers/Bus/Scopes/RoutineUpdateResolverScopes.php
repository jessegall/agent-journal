<?php

declare(strict_types=1);

namespace App\Resolvers\Bus\Scopes;

use App\Bus\Routines\UpdateMessage;
use App\Bus\Routines\UpdateSelection;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of RoutineUpdateResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait RoutineUpdateResolverScopes
{
    /**
     * Reads selection (UpdateSelection) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FOR_DELIVERY = self::scopeForDelivery(...);

    /**
     * Reads message (UpdateMessage) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FOR_MESSAGE = self::scopeForMessage(...);

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeForDelivery(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, UpdateSelection $selection) => $query->forDelivery($selection), $input->selection);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeForMessage(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, UpdateMessage $message) => $query->forMessage($message), $input->message);
    }
}
