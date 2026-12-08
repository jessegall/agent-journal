<?php

declare(strict_types=1);

namespace App\Resolvers\Http\Scopes;

use App\Http\Requests\Log\Dtos\RequestLogFilter;
use App\Models\Support\JournalBuilder;
use App\Support\IdListPage;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of RequestLogEntryResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait RequestLogEntryResolverScopes
{
    /**
     * Reads filter (RequestLogFilter) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure MATCHING = self::scopeMatching(...);

    /**
     * Reads id (string|null) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OLDER_THAN = self::scopeOlderThan(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    /**
     * Reads limit (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure PAST_NEWEST = self::scopePastNewest(...);

    /**
     * Reads filter (RequestLogFilter) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure MATCHING_SEARCH = self::scopeMatchingSearch(...);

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
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeMatching(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, RequestLogFilter $filter) => $query->matching($filter), $input->filter);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOlderThan(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string|null $id = null) => $query->olderThan($id), $input->id);
    }

    public static function scopeNewestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopePastNewest(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->pastNewest($limit), $input->limit);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeMatchingSearch(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, RequestLogFilter $filter) => $query->matchingSearch($filter), $input->filter);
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
}
