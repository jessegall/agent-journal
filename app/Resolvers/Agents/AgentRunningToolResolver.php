<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\AgentRunningTool;
use App\Resolvers\Agents\Generated\AgentRunningToolResolverMakers;
use App\Resolvers\Contracts\TargetResolver;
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
 * The AgentRunningTool records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in AgentRunningToolResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements TargetResolver<AgentRunningTool>
 *
 * @method AgentRunningToolResolver oneById(string $id)
 * @method AgentRunningToolResolver optionalById(string $id)
 * @method AgentRunningToolResolver manyById(string ...$ids)
 * @method AgentRunningToolResolver pageById(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection shownFor(string $agentId)
 */
class AgentRunningToolResolver extends ModelResolver implements TargetResolver
{
    /**
     * @use AgentRunningToolResolverMakers<T>
     */
    use AgentRunningToolResolverMakers;

    /**
     * The agent's running-tool row; none before its first tool call.
     *
     * @return ScopedRecordSelection<AgentRunningTool, AgentRunningToolResolver<AgentRunningTool> & RecordResolver<AgentRunningTool>, AgentRunningToolResolver<Option<AgentRunningTool>> & OptionResolver<AgentRunningTool>, AgentRunningToolResolver<Collection<int, AgentRunningTool>> & CollectionResolver<AgentRunningTool>, AgentRunningToolResolver<LengthAwarePaginator<int, AgentRunningTool>> & PaginatorResolver<AgentRunningTool>>
     */
    protected static function scopeShownFor(string $agentId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAgent($agentId));
    }
}
