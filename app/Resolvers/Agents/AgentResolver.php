<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\Agent;
use App\Resolvers\Agents\Generated\AgentResolverMakers;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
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
 * The Agent records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<Agent>
 *
 * @method static ScopedRecords<Agent, AgentResolver<Agent> & RecordResolver<Agent>, AgentResolver<Option<Agent>> & OptionResolver<Agent>, AgentResolver<Collection<int, Agent>> & CollectionResolver<Agent>, AgentResolver<LengthAwarePaginator<int, Agent>> & PaginatorResolver<Agent>> forSettings(string $id)
 * @method static ScopedRecords<Agent, AgentResolver<Agent> & RecordResolver<Agent>, AgentResolver<Option<Agent>> & OptionResolver<Agent>, AgentResolver<Collection<int, Agent>> & CollectionResolver<Agent>, AgentResolver<LengthAwarePaginator<int, Agent>> & PaginatorResolver<Agent>> forFolderChange(string $id)
 */
class AgentResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use AgentResolverMakers<T>
     */
    use AgentResolverMakers;

    /**
     * The agent of this id, locked until the transaction ends while the owner sets its dispatch rights.
     *
     * @return ScopedRecords<Agent, AgentResolver<Agent> & RecordResolver<Agent>, AgentResolver<Option<Agent>> & OptionResolver<Agent>, AgentResolver<Collection<int, Agent>> & CollectionResolver<Agent>, AgentResolver<LengthAwarePaginator<int, Agent>> & PaginatorResolver<Agent>>
     */
    protected static function scopeForSettings(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id));
    }

    /**
     * The agent of this id, locked until the transaction ends while its folder changes.
     *
     * @return ScopedRecords<Agent, AgentResolver<Agent> & RecordResolver<Agent>, AgentResolver<Option<Agent>> & OptionResolver<Agent>, AgentResolver<Collection<int, Agent>> & CollectionResolver<Agent>, AgentResolver<LengthAwarePaginator<int, Agent>> & PaginatorResolver<Agent>>
     */
    protected static function scopeForFolderChange(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id));
    }
}
