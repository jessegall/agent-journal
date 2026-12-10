<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of NumberGroupResolver by name, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait NumberGroupResolverScopes
{
    /**
     * Reads holderType (string), holderId (string) and recordType (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FOR_RECORDS = self::scopeForRecords(...);

    /**
     * Reads name (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure NAMED = self::scopeNamed(...);

    /**
     * Reads recordType (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_JOURNAL = self::scopeOfJournal(...);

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
    public static function scopeForRecords(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $holderType, string $holderId, string $recordType) => $query->forRecords($holderType, $holderId, $recordType), $input->holderType, $input->holderId, $input->recordType);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeNamed(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $name) => $query->named($name), $input->name);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfJournal(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $recordType) => $query->ofJournal($recordType), $input->recordType);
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

    public function forRecords(string $holderType, string $holderId, string $recordType): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $holderType, string $holderId, string $recordType) => $query->forRecords($holderType, $holderId, $recordType), $holderType, $holderId, $recordType));
    }

    public function named(string $name): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $name) => $query->named($name), $name));
    }

    public function ofJournal(string $recordType): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $recordType) => $query->ofJournal($recordType), $recordType));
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

    public function forShare(string $shareId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $shareId) => $query->whereRelatedKey('shares', $shareId), $shareId));
    }

    public function forSkill(string $skillId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $skillId) => $query->whereRelatedKey('skills', $skillId), $skillId));
    }
}
