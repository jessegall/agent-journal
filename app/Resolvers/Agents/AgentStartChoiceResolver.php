<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\AgentStartChoice;
use App\Resolvers\Agents\Generated\AgentStartChoiceResolverMakers;
use App\Resolvers\Contracts\SubjectResolver;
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
 * The AgentStartChoice records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in AgentStartChoiceResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<AgentStartChoice>
 *
 * @method static AgentStartChoiceResolver<AgentStartChoice> & RecordResolver<AgentStartChoice> oneById(string $id)
 * @method static AgentStartChoiceResolver<Option<AgentStartChoice>> & OptionResolver<AgentStartChoice> optionalById(string $id)
 * @method static AgentStartChoiceResolver<Collection<int, AgentStartChoice>> & CollectionResolver<AgentStartChoice> manyById(string ...$ids)
 * @method static AgentStartChoiceResolver<LengthAwarePaginator<int, AgentStartChoice>> & PaginatorResolver<AgentStartChoice> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<AgentStartChoice, AgentStartChoiceResolver<AgentStartChoice> & RecordResolver<AgentStartChoice>, AgentStartChoiceResolver<Option<AgentStartChoice>> & OptionResolver<AgentStartChoice>, AgentStartChoiceResolver<Collection<int, AgentStartChoice>> & CollectionResolver<AgentStartChoice>, AgentStartChoiceResolver<LengthAwarePaginator<int, AgentStartChoice>> & PaginatorResolver<AgentStartChoice>> for(string $agentId)
 * @method static AgentStartChoiceResolver<array<string, AgentStartChoice>> forAgents(array<int, int|string> $ids)
 */
class AgentStartChoiceResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use AgentStartChoiceResolverMakers<T>
     */
    use AgentStartChoiceResolverMakers;

    /**
     * The choice the agent's next start runs on; none while nothing was chosen.
     *
     * @return ScopedRecordSelection<AgentStartChoice, AgentStartChoiceResolver<AgentStartChoice> & RecordResolver<AgentStartChoice>, AgentStartChoiceResolver<Option<AgentStartChoice>> & OptionResolver<AgentStartChoice>, AgentStartChoiceResolver<Collection<int, AgentStartChoice>> & CollectionResolver<AgentStartChoice>, AgentStartChoiceResolver<LengthAwarePaginator<int, AgentStartChoice>> & PaginatorResolver<AgentStartChoice>>
     */
    protected static function scopeFor(string $agentId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAgent($agentId));
    }

    /**
     * The choices the agents' next starts run on, by agent id; an agent nothing was chosen for has none.
     *
     * @param  array<int, int|string>  $ids
     * @return AgentStartChoiceResolver<array<string, AgentStartChoice>>
     */
    protected static function scopeForAgents(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readForAgents($query, $ids));
    }

    /**
     * @param  JournalBuilder<AgentStartChoice>  $query
     * @param  array<int, int|string>  $ids
     * @return array<string, AgentStartChoice>
     */
    private static function readForAgents(JournalBuilder $query, array $ids): array
    {
        return $query->ofAgents($ids)->get()->keyBy('agent_id')->all();
    }
}
