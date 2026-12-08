<?php

declare(strict_types=1);

namespace App\Resolvers\Http\Scopes;

use App\Http\Requests\Log\Dtos\RequestLogFilter;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of RequestLogEntryResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait RequestLogEntryResolverScopes
{
    public const Closure MATCHING = self::scopeMatching(...);

    public const Closure OLDER_THAN = self::scopeOlderThan(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure PAST_NEWEST = self::scopePastNewest(...);

    public const Closure MATCHING_SEARCH = self::scopeMatchingSearch(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeMatching(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, RequestLogFilter $filter) => $query->matching($filter), $input->filter);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOlderThan(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string|null $id) => $query->olderThan($id), $input->id);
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
    public static function scopePastNewest(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->pastNewest($limit), $input->limit);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeMatchingSearch(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, RequestLogFilter $filter) => $query->matchingSearch($filter), $input->filter);
    }
}
