<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\AgentRunningTool;
use App\Resolvers\Agents\Generated\AgentRunningToolResolverMakers;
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
 * The AgentRunningTool records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in AgentRunningToolResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<AgentRunningTool>
 *
 * @method static ScopedRecords<AgentRunningTool, AgentRunningToolResolver<AgentRunningTool> & RecordResolver<AgentRunningTool>, AgentRunningToolResolver<Option<AgentRunningTool>> & OptionResolver<AgentRunningTool>, AgentRunningToolResolver<Collection<int, AgentRunningTool>> & CollectionResolver<AgentRunningTool>, AgentRunningToolResolver<LengthAwarePaginator<int, AgentRunningTool>> & PaginatorResolver<AgentRunningTool>> shownOf(string $agentId)
 * @method static ScopedRecords<AgentRunningTool, AgentRunningToolResolver<AgentRunningTool> & RecordResolver<AgentRunningTool>, AgentRunningToolResolver<Option<AgentRunningTool>> & OptionResolver<AgentRunningTool>, AgentRunningToolResolver<Collection<int, AgentRunningTool>> & CollectionResolver<AgentRunningTool>, AgentRunningToolResolver<LengthAwarePaginator<int, AgentRunningTool>> & PaginatorResolver<AgentRunningTool>> for(string $agentId)
 */
class AgentRunningToolResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use AgentRunningToolResolverMakers<T>
     */
    use AgentRunningToolResolverMakers;

    /**
     * The agent's running-tool row; none before its first tool call.
     *
     * @return ScopedRecords<AgentRunningTool, AgentRunningToolResolver<AgentRunningTool> & RecordResolver<AgentRunningTool>, AgentRunningToolResolver<Option<AgentRunningTool>> & OptionResolver<AgentRunningTool>, AgentRunningToolResolver<Collection<int, AgentRunningTool>> & CollectionResolver<AgentRunningTool>, AgentRunningToolResolver<LengthAwarePaginator<int, AgentRunningTool>> & PaginatorResolver<AgentRunningTool>>
     */
    protected static function scopeShownOf(string $agentId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAgent($agentId));
    }

    /**
     * The agent's row, locked, if a tool call has been recorded.
     *
     * @return ScopedRecords<AgentRunningTool, AgentRunningToolResolver<AgentRunningTool> & RecordResolver<AgentRunningTool>, AgentRunningToolResolver<Option<AgentRunningTool>> & OptionResolver<AgentRunningTool>, AgentRunningToolResolver<Collection<int, AgentRunningTool>> & CollectionResolver<AgentRunningTool>, AgentRunningToolResolver<LengthAwarePaginator<int, AgentRunningTool>> & PaginatorResolver<AgentRunningTool>>
     */
    protected static function scopeFor(string $agentId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAgent($agentId));
    }
}
