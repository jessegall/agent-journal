<?php

declare(strict_types=1);

namespace App\Resolvers\Http;

use App\Http\Models\RequestLogEntry;
use App\Http\Requests\Log\Dtos\RequestLogFilter;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The RequestLogEntry records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, RequestLogEntry>
 *
 * @method RequestLogEntryResolver<RequestLogEntry> one(string $id)
 * @method RequestLogEntryResolver<Option<RequestLogEntry>> option(string $id)
 * @method RequestLogEntryResolver collection(string ...$ids)
 * @method RequestLogEntryResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection page(RequestLogFilter $filter, string|null $beforeId, int $limit)
 * @method RequestLogEntryResolver<RequestLogEntry> withId(string $id)
 * @method RequestLogEntryResolver<int> countMatching(RequestLogFilter $filter)
 * @method RequestLogEntryResolver<int> countAll()
 *
 * @phpstan-method RequestLogEntryResolver<Collection<int, RequestLogEntry>> collection(string ...$ids)
 * @phpstan-method RequestLogEntryResolver<LengthAwarePaginator<int, RequestLogEntry>> paginator(RecordPage $page, string ...$ids)
 */
class RequestLogEntryResolver extends ModelResolver
{
    /**
     * @return class-string<RequestLogEntry>
     */
    public static function modelClass(): string
    {
        return RequestLogEntry::class;
    }

    /**
     * A page of the requests the filter keeps, newest first, older than the request of this id when one is given.
     *
     * @return ScopedRecordSelection<RequestLogEntry>
     */
    protected static function scopePage(RequestLogFilter $filter, string|null $beforeId, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->tap($filter->filter(...))
            ->olderThan($beforeId)
            ->newestFirst()
            ->limit($limit));
    }

    /**
     * The request log entry with this id.
     *
     * @return RequestLogEntryResolver<RequestLogEntry>
     */
    protected static function scopeWithId(string $id): self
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
    protected static function scopeCountMatching(RequestLogFilter $filter): self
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
    protected static function scopeCountAll(): self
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
}
