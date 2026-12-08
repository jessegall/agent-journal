<?php

declare(strict_types=1);

namespace App\Resolvers\Records\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of PendingFactDeliveryResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait PendingFactDeliveryResolverScopes
{
    public const Closure OF_OCCURRENCE = self::scopeOfOccurrence(...);

    public const Closure DUE = self::scopeDue(...);

    public const Closure OLDEST_DUE_FIRST = self::scopeOldestDueFirst(...);

    public const Closure FINISHED_BEFORE = self::scopeFinishedBefore(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfOccurrence(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $subscriber, string $factType, string $occurrenceId) => $query->ofOccurrence($subscriber, $factType, $occurrenceId), $input->subscriber, $input->factType, $input->occurrenceId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeDue(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->due($moment), $input->moment);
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
    public static function scopeFinishedBefore(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->finishedBefore($moment), $input->moment);
    }
}
