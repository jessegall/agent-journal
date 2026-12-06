<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Scopes;

use App\Actors\Contracts\CurrentActor;
use App\Agents\AgentInspection;
use App\Agents\Models\AgentSession;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\RecordScope;
use Illuminate\Database\Eloquent\Model;

/**
 * The newest agent sessions the actor of this request may see: every agent's for one who sees every
 * agent, otherwise their own.
 *
 * @implements RecordScope<AgentSession>
 */
final readonly class VisibleSessionsScope implements RecordScope
{
    private const int MOST_SESSIONS = 200;

    public function __construct(private AgentInspection $inspection, private CurrentActor $actors) {}

    public function accepts(Model $model): bool
    {
        return $model instanceof AgentSession;
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     */
    public function apply(JournalBuilder $query): void
    {
        $query->newestFirst()->limit(self::MOST_SESSIONS);

        if (! $this->inspection->seesEveryAgent()) {
            $agentId = $this->actors->actor()->actorId();
            $query->ofAgents([$agentId]);
        }
    }
}
