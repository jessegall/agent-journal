<?php

declare(strict_types=1);

namespace App\Resolvers\Accounts\Scopes;

use App\Accounts\Enums\SignInMethod;
use App\Drivers\DriverKey;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of AccountResolver by name, written by tools/refactoring/resolver-scopes.php.
 *
 * @code-commandments-generated
 */
trait AccountResolverScopes
{
    public const Closure BY_LABEL = self::scopeByLabel(...);

    /**
     * Reads driver (DriverKey) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_DRIVER = self::scopeOfDriver(...);

    /**
     * Reads driver (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_DRIVER_ACROSS_OWNERS = self::scopeOfDriverAcrossOwners(...);

    /**
     * Reads accountId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_DRIVER_OF_ACCOUNT = self::scopeOfDriverOfAccount(...);

    /**
     * Reads method (SignInMethod) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure SIGNED_IN_BY = self::scopeSignedInBy(...);

    /**
     * Reads label (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure LABELLED = self::scopeLabelled(...);

    public const Closure START_DEFAULT = self::scopeStartDefault(...);

    public const Closure RESULT_OF_OUTER_ATTEMPT = self::scopeResultOfOuterAttempt(...);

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

    public static function scopeByLabel(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->byLabel());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfDriver(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, DriverKey $driver) => $query->ofDriver($driver), $input->driver);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfDriverAcrossOwners(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $driver) => $query->ofDriverAcrossOwners($driver), $input->driver);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfDriverOfAccount(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $accountId) => $query->ofDriverOfAccount($accountId), $input->accountId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeSignedInBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, SignInMethod $method) => $query->signedInBy($method), $input->method);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeLabelled(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $label) => $query->labelled($label), $input->label);
    }

    public static function scopeStartDefault(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->startDefault());
    }

    public static function scopeResultOfOuterAttempt(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->resultOfOuterAttempt());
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

    public function byLabel(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->byLabel()));
    }

    public function ofDriver(DriverKey $driver): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, DriverKey $driver) => $query->ofDriver($driver), $driver));
    }

    public function ofDriverAcrossOwners(string $driver): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $driver) => $query->ofDriverAcrossOwners($driver), $driver));
    }

    public function ofDriverOfAccount(string $accountId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $accountId) => $query->ofDriverOfAccount($accountId), $accountId));
    }

    public function signedInBy(SignInMethod $method): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, SignInMethod $method) => $query->signedInBy($method), $method));
    }

    public function labelled(string $label): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $label) => $query->labelled($label), $label));
    }

    public function resultOfOuterAttempt(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->resultOfOuterAttempt()));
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
