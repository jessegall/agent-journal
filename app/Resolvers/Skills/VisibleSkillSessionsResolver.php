<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Actors\Contracts\CurrentActor;
use App\Agents\AgentInspection;
use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * The newest agent sessions whose skills the actor of this request may see: every agent's for one who sees every
 * agent, otherwise their own.
 *
 * @extends AbstractResolver<Collection<int, AgentSession>>
 */
#[Scoped]
final class VisibleSkillSessionsResolver extends AbstractResolver
{
    private const int MOST_SESSIONS = 200;

    private function __construct(
        private readonly AgentInspection $inspection,
        private readonly CurrentActor $actors,
    ) {}

    /**
     * @return Collection<int, AgentSession>
     */
    protected function resolveValue(): Collection
    {
        if ($this->inspection->seesEveryAgent()) {
            return AgentSessionResolver::withScope($this->newestSessions(...))->many()->resolve();
        }

        $agentId = $this->actors->actor()->actorId();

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
