<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of TurnDispatchResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait TurnDispatchResolverScopes
{
    public const Closure NEXT_DUE = self::scopeNextDue(...);

    public const Closure DUE = self::scopeDue(...);

    public const Closure OLDEST_DUE_FIRST = self::scopeOldestDueFirst(...);

    public const Closure HELD_BY = self::scopeHeldBy(...);

    public const Closure CLAIMED = self::scopeClaimed(...);

    public const Closure CLAIMED_BATCH = self::scopeClaimedBatch(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNextDue(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->nextDue());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeDue(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->due());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOldestDueFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestDueFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeHeldBy(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $claim) => $query->heldBy($claim), $input->claim);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeClaimed(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->claimed());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeClaimedBatch(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->claimedBatch($limit), $input->limit);
    }
}
