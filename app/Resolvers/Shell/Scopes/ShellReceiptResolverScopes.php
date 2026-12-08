<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Scopes;

use App\Models\Support\JournalBuilder;
use App\Shell\ReceiptCaller;
use App\Support\IdListPage;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ShellReceiptResolver by name, written by tools/refactoring/resolver-scopes.php.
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
     * Reads page (IdListPage) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure ON_ID_PAGE = self::scopeOnIdPage(...);

    /**
     * Reads limit (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure AT_MOST = self::scopeAtMost(...);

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
        return new ClosureScope(static fn (JournalBuilder $query, array|string $ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOnIdPage(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, IdListPage $page) => $query->onIdPage($page), $input->page);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeAtMost(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->atMost($limit), $input->limit);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUpdatedSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }
}
