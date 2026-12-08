<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ShellReceiptResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ShellReceiptResolverScopes
{
    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure PAST_RETENTION = self::scopePastRetention(...);

    public const Closure PAST_REFUSAL_WINDOW = self::scopePastRefusalWindow(...);

    public const Closure OF_REQUEST = self::scopeOfRequest(...);

    public const Closure OF_COMMAND_BY = self::scopeOfCommandBy(...);

    public const Closure CREATED_SINCE = self::scopeCreatedSince(...);

    public const Closure WITH_REQUEST_KEY = self::scopeWithRequestKey(...);

    public const Closure WITH_CONTRACT_MAJOR = self::scopeWithContractMajor(...);

    public const Closure NEWEST_CREATED_FIRST = self::scopeNewestCreatedFirst(...);

    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure WITH_ID = self::scopeWithId(...);

    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOldestFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopePastRetention(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $now) => $query->pastRetention($now), $input->now);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopePastRefusalWindow(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $now) => $query->pastRefusalWindow($now), $input->now);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfRequest(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $command, string $requestKey) => $query->ofRequest($command, $requestKey), $input->command, $input->requestKey);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfCommandBy(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $command, string $authorId) => $query->ofCommandBy($command, $authorId), $input->command, $input->authorId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeCreatedSince(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $since) => $query->createdSince($since), $input->since);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithRequestKey(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $requestKey) => $query->withRequestKey($requestKey), $input->requestKey);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithContractMajor(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $major) => $query->withContractMajor($major), $input->major);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNewestCreatedFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestCreatedFirst());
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

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNewestFirst(InputProxy $input): ClosureScope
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
