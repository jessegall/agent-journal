<?php

declare(strict_types=1);

namespace App\Resolvers\Bus\Scopes;

use App\Bus\Routines\ActionIdentity;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of RoutineCommandReceiptResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait RoutineCommandReceiptResolverScopes
{
    public const Closure FOR_IDENTITY = self::scopeForIdentity(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeForIdentity(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActionIdentity $identity) => $query->forIdentity($identity), $input->identity);
    }
}
