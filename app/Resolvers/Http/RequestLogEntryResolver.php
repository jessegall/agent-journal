<?php

declare(strict_types=1);

namespace App\Resolvers\Http;

use App\Http\Models\RequestLogEntry;
use App\Http\Requests\Log\Dtos\RequestLogFilter;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Http\Concerns\RequestLogEntryResolverIdeSupport;
use App\Resolvers\Http\Scopes\RequestLogEntryResolverScopes;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use Carbon\CarbonImmutable;

/**
 * The RequestLogEntry records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, RequestLogEntry>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static RequestLogEntryResolver<RequestLogEntry> one(string $id)
 * @method static RequestLogEntryResolver<Option<RequestLogEntry>> option(string $id)
 * @method static RequestLogEntryResolver<Collection<int, RequestLogEntry>> collection(string|iterable ...$ids)
 * @method RequestLogEntryResolver<T> byId(string $id)
 * @method RequestLogEntryResolver<T> byIds(list<string> $ids)
 * @method RequestLogEntryResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method RequestLogEntryResolver<T> ignoringMissing()
 * @method RequestLogEntryResolver<T> newestFirst()
 * @method RequestLogEntryResolver<T> createdBefore(CarbonImmutable $moment)
 * @method RequestLogEntryResolver<T> createdAfter(CarbonImmutable $moment)
 * @method RequestLogEntryResolver<T> oldestFirst()
 * @method RequestLogEntryResolver<T> updatedSince(CarbonImmutable $moment)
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
