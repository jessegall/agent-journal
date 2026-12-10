<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of NotificationOccurrenceResolver by name, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait NotificationOccurrenceResolverScopes
{
    /**
     * Reads key (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure KEYED = self::scopeKeyed(...);

    /**
     * Reads key (string) and ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure TARGETING = self::scopeTargeting(...);

    /**
     * Reads targetKey (string) and targetId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure SUBJECT_TARGET = self::scopeSubjectTarget(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    /**
     * Reads ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_ID = self::scopeWithId(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeKeyed(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $key) => $query->keyed($key), $input->key);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeTargeting(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $key, array|string ...$ids) => $query->targeting($key, $ids), $input->key, $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeSubjectTarget(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $targetKey, string $targetId) => $query->subjectTarget($targetKey, $targetId), $input->targetKey, $input->targetId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCreatedBefore(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $input->moment);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCreatedAfter(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $input->moment);
    }

    public static function scopeOldestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    public static function scopeNewestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithId(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUpdatedSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }

    public function keyed(string $key): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $key) => $query->keyed($key), $key));
    }

    public function targeting(string $key, array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $key, array|string ...$ids) => $query->targeting($key, $ids), $key, $ids));
    }

    public function subjectTarget(string $targetKey, string $targetId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $targetKey, string $targetId) => $query->subjectTarget($targetKey, $targetId), $targetKey, $targetId));
    }

    public function createdBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $moment));
    }

    public function createdAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $moment));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst()));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst()));
    }

    public function withId(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->withId($ids), $ids));
    }

    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $moment));
    }
}
