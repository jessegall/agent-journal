<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\AgentProject;
use App\Resolvers\Agents\Generated\AgentProjectResolverMakers;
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
 * The AgentProject records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in AgentProjectResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<AgentProject>
 *
 * @method static ScopedRecords<AgentProject, AgentProjectResolver<AgentProject> & RecordResolver<AgentProject>, AgentProjectResolver<Option<AgentProject>> & OptionResolver<AgentProject>, AgentProjectResolver<Collection<int, AgentProject>> & CollectionResolver<AgentProject>, AgentProjectResolver<LengthAwarePaginator<int, AgentProject>> & PaginatorResolver<AgentProject>> ofAgent(string $agentId)
 */
class AgentProjectResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use AgentProjectResolverMakers<T>
     */
    use AgentProjectResolverMakers;

    /**
     * The agent's projects, its main one first, then by when it was given each.
     *
     * @return ScopedRecords<AgentProject, AgentProjectResolver<AgentProject> & RecordResolver<AgentProject>, AgentProjectResolver<Option<AgentProject>> & OptionResolver<AgentProject>, AgentProjectResolver<Collection<int, AgentProject>> & CollectionResolver<AgentProject>, AgentProjectResolver<LengthAwarePaginator<int, AgentProject>> & PaginatorResolver<AgentProject>>
     */
    protected static function scopeOfAgent(string $agentId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAgent($agentId)->mainFirst());
    }
}
