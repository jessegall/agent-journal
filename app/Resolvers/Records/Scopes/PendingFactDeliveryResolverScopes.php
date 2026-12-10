<?php

declare(strict_types=1);

namespace App\Resolvers\Records\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of PendingFactDeliveryResolver by name, written by tools/refactoring/resolver-scopes.php.
 *
 * @code-commandments-generated
 */
trait PendingFactDeliveryResolverScopes
{
    /**
     * Reads limit (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure DUE_BATCH = self::scopeDueBatch(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure DUE = self::scopeDue(...);

    public const Closure OLDEST_DUE_FIRST = self::scopeOldestDueFirst(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FINISHED_BEFORE = self::scopeFinishedBefore(...);

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeDueBatch(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->dueBatch($limit), $input->limit);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeDue(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->due($moment), $input->moment);
    }

    public static function scopeOldestDueFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestDueFirst());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeFinishedBefore(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->finishedBefore($moment), $input->moment);
    }

    public function dueBatch(int $limit): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->dueBatch($limit), $limit));
    }

    public function due(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->due($moment), $moment));
    }

    public function oldestDueFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->oldestDueFirst()));
    }

    public function finishedBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->finishedBefore($moment), $moment));
    }
}
