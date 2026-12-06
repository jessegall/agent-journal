<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\AgentStartChoice;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The AgentStartChoice records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, AgentStartChoice>
 *
 * @method AgentStartChoiceResolver one(string $id)
 * @method AgentStartChoiceResolver option(string $id)
 * @method AgentStartChoiceResolver collection(string ...$ids)
 * @method AgentStartChoiceResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection for(string $agentId)
 * @method AgentStartChoiceResolver forAgents(array $ids)
 */
class AgentStartChoiceResolver extends ModelResolver
{
    /**
     * @return class-string<AgentStartChoice>
     */
    public static function modelClass(): string
    {
        return AgentStartChoice::class;
    }

    /**
     * The choice the agent's next start runs on; none while nothing was chosen.
     *
     * @return ScopedRecordSelection<AgentStartChoice>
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
