<?php

declare(strict_types=1);

namespace App\Resolvers\Accounts\Scopes;

use App\Accounts\Enums\SignInMethod;
use App\Drivers\DriverKey;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of AccountResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait AccountResolverScopes
{
    public const Closure BY_LABEL = self::scopeByLabel(...);

    public const Closure OF_DRIVER = self::scopeOfDriver(...);

    public const Closure OF_DRIVER_ACROSS_OWNERS = self::scopeOfDriverAcrossOwners(...);

    public const Closure OF_DRIVER_OF_ACCOUNT = self::scopeOfDriverOfAccount(...);

    public const Closure SIGNED_IN_BY = self::scopeSignedInBy(...);

    public const Closure LABELLED = self::scopeLabelled(...);

    public const Closure START_DEFAULT = self::scopeStartDefault(...);

    public const Closure RESULT_OF_OUTER_ATTEMPT = self::scopeResultOfOuterAttempt(...);

    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure WITH_ID = self::scopeWithId(...);

    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    public static function scopeByLabel(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->byLabel());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfDriver(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, DriverKey $driver) => $query->ofDriver($driver), $input->driver);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfDriverAcrossOwners(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $driver) => $query->ofDriverAcrossOwners($driver), $input->driver);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfDriverOfAccount(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $accountId) => $query->ofDriverOfAccount($accountId), $input->accountId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeSignedInBy(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, SignInMethod $method) => $query->signedInBy($method), $input->method);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeLabelled(InputProxy $input): ClosureScope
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
     * @param  InputProxy<object>  $input
     */
    public static function scopeCreatedBefore(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $input->moment);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeCreatedAfter(InputProxy $input): ClosureScope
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
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithId(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string $ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUpdatedSince(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }
}
