<?php

declare(strict_types=1);

namespace App\Resolvers\Http;

use App\Http\Models\RequestLogEntry;
use App\Http\Requests\Log\Dtos\RequestLogFilter;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Http\Generated\RequestLogEntryResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The RequestLogEntry records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in RequestLogEntryResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<RequestLogEntry>
 *
 * @method static RequestLogEntryResolver<RequestLogEntry> & RecordResolver<RequestLogEntry> oneById(string $id)
 * @method static RequestLogEntryResolver<Option<RequestLogEntry>> & OptionResolver<RequestLogEntry> optionalById(string $id)
 * @method static RequestLogEntryResolver<Collection<int, RequestLogEntry>> & CollectionResolver<RequestLogEntry> manyById(string ...$ids)
 * @method static RequestLogEntryResolver<LengthAwarePaginator<int, RequestLogEntry>> & PaginatorResolver<RequestLogEntry> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<RequestLogEntry, RequestLogEntryResolver<RequestLogEntry> & RecordResolver<RequestLogEntry>, RequestLogEntryResolver<Option<RequestLogEntry>> & OptionResolver<RequestLogEntry>, RequestLogEntryResolver<Collection<int, RequestLogEntry>> & CollectionResolver<RequestLogEntry>, RequestLogEntryResolver<LengthAwarePaginator<int, RequestLogEntry>> & PaginatorResolver<RequestLogEntry>> page(RequestLogFilter $filter, string|null $beforeId, int $limit)
 * @method static RequestLogEntryResolver<RequestLogEntry> withId(string $id)
 * @method static RequestLogEntryResolver<int> countMatching(RequestLogFilter $filter)
 * @method static RequestLogEntryResolver<int> countAll()
 */
class RequestLogEntryResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use RequestLogEntryResolverMakers<T>
     */
    use RequestLogEntryResolverMakers;

    /**
     * A page of the requests the filter keeps, newest first, older than the request of this id when one is given.
     *
     * @return ScopedRecordSelection<RequestLogEntry, RequestLogEntryResolver<RequestLogEntry> & RecordResolver<RequestLogEntry>, RequestLogEntryResolver<Option<RequestLogEntry>> & OptionResolver<RequestLogEntry>, RequestLogEntryResolver<Collection<int, RequestLogEntry>> & CollectionResolver<RequestLogEntry>, RequestLogEntryResolver<LengthAwarePaginator<int, RequestLogEntry>> & PaginatorResolver<RequestLogEntry>>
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
