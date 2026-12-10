<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\AgentStackRecord;
use App\Resolvers\Agents\Concerns\AgentStackRecordResolverIdeSupport;
use App\Resolvers\Agents\Scopes\AgentStackRecordResolverScopes;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use Carbon\CarbonImmutable;

/**
 * The AgentStackRecord records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, AgentStackRecord>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static AgentStackRecordResolver<AgentStackRecord> one(string $id)
 * @method static AgentStackRecordResolver<Option<AgentStackRecord>> option(string $id)
 * @method static AgentStackRecordResolver<Collection<int, AgentStackRecord>> collection(string|iterable ...$ids)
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
}
