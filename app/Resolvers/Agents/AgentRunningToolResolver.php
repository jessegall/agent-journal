<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\AgentRunningTool;
use App\Resolvers\Agents\Generated\AgentRunningToolResolverMakers;
use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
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
 * @implements SubjectResolver<AgentRunningTool>
 *
 * @method static AgentRunningToolResolver<AgentRunningTool> & RecordResolver<AgentRunningTool> oneById(string $id)
 * @method static AgentRunningToolResolver<Option<AgentRunningTool>> & OptionResolver<AgentRunningTool> optionalById(string $id)
 * @method static AgentRunningToolResolver<Collection<int, AgentRunningTool>> & CollectionResolver<AgentRunningTool> manyById(string ...$ids)
 * @method static AgentRunningToolResolver<LengthAwarePaginator<int, AgentRunningTool>> & PaginatorResolver<AgentRunningTool> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecords<AgentRunningTool, AgentRunningToolResolver<AgentRunningTool> & RecordResolver<AgentRunningTool>, AgentRunningToolResolver<Option<AgentRunningTool>> & OptionResolver<AgentRunningTool>, AgentRunningToolResolver<Collection<int, AgentRunningTool>> & CollectionResolver<AgentRunningTool>, AgentRunningToolResolver<LengthAwarePaginator<int, AgentRunningTool>> & PaginatorResolver<AgentRunningTool>> shownOf(string $agentId)
 * @method static ScopedRecords<AgentRunningTool, AgentRunningToolResolver<AgentRunningTool> & RecordResolver<AgentRunningTool>, AgentRunningToolResolver<Option<AgentRunningTool>> & OptionResolver<AgentRunningTool>, AgentRunningToolResolver<Collection<int, AgentRunningTool>> & CollectionResolver<AgentRunningTool>, AgentRunningToolResolver<LengthAwarePaginator<int, AgentRunningTool>> & PaginatorResolver<AgentRunningTool>> for(string $agentId)
 */
class AgentRunningToolResolver extends ModelResolver implements SubjectResolver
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
