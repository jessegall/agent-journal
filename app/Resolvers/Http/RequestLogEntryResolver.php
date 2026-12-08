<?php

declare(strict_types=1);

namespace App\Resolvers\Http;

use App\Http\Models\RequestLogEntry;
use App\Http\Requests\Log\Dtos\RequestLogFilter;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Http\Concerns\RequestLogEntryResolverIdeSupport;
use App\Resolvers\Http\Scopes\RequestLogEntryResolverScopes;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;

/**
 * The RequestLogEntry records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, RequestLogEntry>
 */
class RequestLogEntryResolver extends ModelResolver
{
    use RequestLogEntryResolverIdeSupport;
    use RequestLogEntryResolverScopes;

    /**
     * The request log entry with this id.
     *
     * @return RequestLogEntryResolver<RequestLogEntry>
     */
    public static function withId(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readWithId($query, $id));
    }

    /**
     * @param  JournalBuilder<RequestLogEntry>  $query
     */
    private static function readWithId(JournalBuilder $query, string $id): RequestLogEntry
    {
        return $query->whereKey($id)->firstOrFail();
    }

    /**
     * How many request log entries the filter matches.
     *
     * @return RequestLogEntryResolver<int>
     */
    public static function countMatching(RequestLogFilter $filter): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readCountMatching($query, $filter));
    }

    /**
     * @param  JournalBuilder<RequestLogEntry>  $query
     */
    private static function readCountMatching(JournalBuilder $query, RequestLogFilter $filter): int
    {
        return $query->tap($filter->filter(...))->count();
    }

    /**
     * How many request log entries there are.
     *
     * @return RequestLogEntryResolver<int>
     */
    public static function countAll(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readCountAll($query));
    }

    /**
     * @param  JournalBuilder<RequestLogEntry>  $query
     */
    private static function readCountAll(JournalBuilder $query): int
    {
        return $query->count();
    }

    /**
     * A page of the requests the filter keeps, newest first, older than the request of this id when one is given.
     *
     * @return ScopedRecordSelection<RequestLogEntry>
     */
    public static function page(RequestLogFilter $filter, string|null $beforeId, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->tap($filter->filter(...))
            ->olderThan($beforeId)
            ->newestFirst()
            ->limit($limit));
    }
}
