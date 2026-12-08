<?php

declare(strict_types=1);

namespace App\Resolvers\Bus\Scopes;

use App\Bus\Routines\UpdateMessage;
use App\Bus\Routines\UpdateSelection;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of RoutineUpdateResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait RoutineUpdateResolverScopes
{
    public const Closure FOR_DELIVERY = self::scopeForDelivery(...);

    public const Closure FOR_MESSAGE = self::scopeForMessage(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeForDelivery(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, UpdateSelection $selection) => $query->forDelivery($selection), $input->selection);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeForMessage(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, UpdateMessage $message) => $query->forMessage($message), $input->message);
    }
}
