<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Actors\Contracts\CurrentActor;
use App\Agents\AgentInspection;
use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CallbackResolver;
use App\Support\Resolver\DelegatingResolver;
use App\Support\Resolver\Resolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * The newest agent sessions whose skills the actor of this request may see: every agent's for one who sees every
 * agent, otherwise their own.
 *
 * @extends DelegatingResolver<Collection<int, AgentSession>>
 */
#[Scoped]
final class VisibleSkillSessionsResolver extends DelegatingResolver
{
    private const int MOST_SESSIONS = 200;

    protected function delegate(): Resolver
    {
        return new CallbackResolver($this->visibleSessions(...));
    }

    /**
     * @return Collection<int, AgentSession>
     */
    private function visibleSessions(AgentInspection $inspection, CurrentActor $actors): Collection
    {
        if ($inspection->seesEveryAgent()) {
            return AgentSessionResolver::withScope($this->newestSessions(...))->many()->resolve();
        }

        $agentId = $actors->actor()->actorId();

        return AgentSessionResolver::withScope(fn (JournalBuilder $query) => $this->newestOfAgent($query, $agentId))
            ->many()
            ->resolve();
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     */
    private function newestSessions(JournalBuilder $query): void
    {
        $query->newestFirst()->limit(self::MOST_SESSIONS);
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     */
    private function newestOfAgent(JournalBuilder $query, string $agentId): void
    {
        $query->ofAgents([$agentId])->newestFirst()->limit(self::MOST_SESSIONS);
    }
}
