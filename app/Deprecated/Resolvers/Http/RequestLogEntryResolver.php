<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Http;

use App\Deprecated\Http\Models\RequestLogEntry;
use App\Deprecated\Http\Requests\Log\Dtos\RequestLogFilter;
use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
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
 * Written by php tools/refactor resolver-methods:
 *
 * @method RequestLogEntryResolver<T> byId(string $id)
 * @method RequestLogEntryResolver<T> byIds(list<string> $ids)
 * @method RequestLogEntryResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method RequestLogEntryResolver<T> ignoringMissing()
 * @method RequestLogEntryResolver<T> newestFirst()
 * @method RequestLogEntryResolver<T> createdBefore(CarbonImmutable $moment)
 * @method RequestLogEntryResolver<T> createdAfter(CarbonImmutable $moment)
 * @method RequestLogEntryResolver<T> oldestFirst()
 * @method RequestLogEntryResolver<T> updatedSince(CarbonImmutable $moment)
 *
 * @deprecated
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
     * The record of the id; a missing one is refused by name.
     *
     * @return RequestLogEntryResolver<RequestLogEntry>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return RequestLogEntryResolver<Option<RequestLogEntry>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return RequestLogEntryResolver<Collection<int, RequestLogEntry>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return RequestLogEntryResolver<LengthAwarePaginator<int, RequestLogEntry>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }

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
}
