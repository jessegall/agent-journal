<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Agents;

use App\Agents\Models\AgentStackRecord;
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
 * The AgentStackRecord records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, AgentStackRecord>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method AgentStackRecordResolver<T> byId(string $id)
 * @method AgentStackRecordResolver<T> byIds(list<string> $ids)
 * @method AgentStackRecordResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method AgentStackRecordResolver<T> ignoringMissing()
 * @method AgentStackRecordResolver<T> tickingOpenBatchFrom(string $stackId, int $limit)
 * @method AgentStackRecordResolver<T> runningHoldingAnyOf(list<string> $typeKeys)
 * @method AgentStackRecordResolver<T> acrossEveryAgent()
 * @method AgentStackRecordResolver<T> oldestFirst()
 * @method AgentStackRecordResolver<T> newestFirst()
 * @method AgentStackRecordResolver<T> createdBefore(CarbonImmutable $moment)
 * @method AgentStackRecordResolver<T> createdAfter(CarbonImmutable $moment)
 * @method AgentStackRecordResolver<T> updatedSince(CarbonImmutable $moment)
 *
 * @deprecated
 */
class AgentStackRecordResolver extends ModelResolver
{
    /**
     * @return class-string<AgentStackRecord>
     */
    public static function modelClass(): string
    {
        return AgentStackRecord::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return AgentStackRecordResolver<AgentStackRecord>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return AgentStackRecordResolver<Option<AgentStackRecord>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return AgentStackRecordResolver<Collection<int, AgentStackRecord>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return AgentStackRecordResolver<LengthAwarePaginator<int, AgentStackRecord>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
