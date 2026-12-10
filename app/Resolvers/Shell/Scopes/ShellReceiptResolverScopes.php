<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Scopes;

use App\Models\Support\JournalBuilder;
use App\Shell\ReceiptCaller;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ShellReceiptResolver by name, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ShellReceiptResolverScopes
{
    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    /**
     * Reads now (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure PAST_RETENTION = self::scopePastRetention(...);

    /**
     * Reads limit (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure DUE_FOR_EXPIRY = self::scopeDueForExpiry(...);

    /**
     * Reads now (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure PAST_REFUSAL_WINDOW = self::scopePastRefusalWindow(...);

    /**
     * Reads command (string) and requestKey (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_REQUEST = self::scopeOfRequest(...);

    /**
     * Reads caller (ReceiptCaller) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_CALLER = self::scopeOfCaller(...);

    /**
     * Reads command (string) and authorId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_COMMAND_BY = self::scopeOfCommandBy(...);

    /**
     * Reads since (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CREATED_SINCE = self::scopeCreatedSince(...);

    /**
     * Reads requestKey (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_REQUEST_KEY = self::scopeWithRequestKey(...);

    /**
     * Reads major (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_CONTRACT_MAJOR = self::scopeWithContractMajor(...);

    public const Closure NEWEST_CREATED_FIRST = self::scopeNewestCreatedFirst(...);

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

    public static function scopeOldestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopePastRetention(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $now) => $query->pastRetention($now), $input->now);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeDueForExpiry(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->dueForExpiry($limit), $input->limit);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopePastRefusalWindow(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $now) => $query->pastRefusalWindow($now), $input->now);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfRequest(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $command, string $requestKey) => $query->ofRequest($command, $requestKey), $input->command, $input->requestKey);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfCaller(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ReceiptCaller $caller) => $query->ofCaller($caller), $input->caller);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfCommandBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $command, string $authorId) => $query->ofCommandBy($command, $authorId), $input->command, $input->authorId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCreatedSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $since) => $query->createdSince($since), $input->since);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithRequestKey(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $requestKey) => $query->withRequestKey($requestKey), $input->requestKey);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithContractMajor(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $major) => $query->withContractMajor($major), $input->major);
    }

    public static function scopeNewestCreatedFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestCreatedFirst());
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

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst()));
    }

    public function pastRetention(CarbonImmutable $now): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $now) => $query->pastRetention($now), $now));
    }

    public function dueForExpiry(int $limit): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->dueForExpiry($limit), $limit));
    }

    public function pastRefusalWindow(CarbonImmutable $now): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $now) => $query->pastRefusalWindow($now), $now));
    }

    public function ofRequest(string $command, string $requestKey): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $command, string $requestKey) => $query->ofRequest($command, $requestKey), $command, $requestKey));
    }

    public function ofCaller(ReceiptCaller $caller): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ReceiptCaller $caller) => $query->ofCaller($caller), $caller));
    }

    public function ofCommandBy(string $command, string $authorId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $command, string $authorId) => $query->ofCommandBy($command, $authorId), $command, $authorId));
    }

    public function createdSince(CarbonImmutable $since): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $since) => $query->createdSince($since), $since));
    }

    public function withRequestKey(string $requestKey): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $requestKey) => $query->withRequestKey($requestKey), $requestKey));
    }

    public function withContractMajor(int $major): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int $major) => $query->withContractMajor($major), $major));
    }

    public function newestCreatedFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->newestCreatedFirst()));
    }

    public function createdBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $moment));
    }

    public function createdAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $moment));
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
