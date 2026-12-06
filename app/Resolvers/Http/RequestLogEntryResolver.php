<?php

declare(strict_types=1);

namespace App\Resolvers\Http;

use App\Http\Models\RequestLogEntry;
use App\Http\Requests\Log\Dtos\RequestLogFilter;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Http\Generated\RequestLogEntryResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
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
 * @implements ResolvesRecordsContract<RequestLogEntry>
 *
 * @method static ScopedRecords<RequestLogEntry, RequestLogEntryResolver<RequestLogEntry> & RecordResolver<RequestLogEntry>, RequestLogEntryResolver<Option<RequestLogEntry>> & OptionResolver<RequestLogEntry>, RequestLogEntryResolver<Collection<int, RequestLogEntry>> & CollectionResolver<RequestLogEntry>, RequestLogEntryResolver<LengthAwarePaginator<int, RequestLogEntry>> & PaginatorResolver<RequestLogEntry>> page(RequestLogFilter $filter, string|null $beforeId, int $limit)
 */
class RequestLogEntryResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use RequestLogEntryResolverMakers<T>
     */
    use RequestLogEntryResolverMakers;

    /**
     * A page of the requests the filter keeps, newest first, older than the request of this id when one is given.
     *
     * @return ScopedRecords<RequestLogEntry, RequestLogEntryResolver<RequestLogEntry> & RecordResolver<RequestLogEntry>, RequestLogEntryResolver<Option<RequestLogEntry>> & OptionResolver<RequestLogEntry>, RequestLogEntryResolver<Collection<int, RequestLogEntry>> & CollectionResolver<RequestLogEntry>, RequestLogEntryResolver<LengthAwarePaginator<int, RequestLogEntry>> & PaginatorResolver<RequestLogEntry>>
     */
    protected static function scopePage(RequestLogFilter $filter, string|null $beforeId, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->tap($filter->filter(...))->olderThan($beforeId)->newestFirst()->limit($limit));
    }
}
