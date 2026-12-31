<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentRunner;
use Domain\Core\Agents\Models\Agent;

/**
 * Finds an agent the journal may start again when it drops out: one that is listed, stopped with no other, and runs
 * where the journal can start it.
 */
final readonly class RestartableAgentReader
{
    public function __construct(private AgentRunnerResolver $runners) {}

    /**
     * The agent of the actor; none when the journal leaves it as it is.
     *
     * @param  string  $actorId
     * @return Option<Agent>
     */
    public function agentOf(string $actorId): Option
    {
        return Agent::query()->forActorId($actorId)->undismissed()->option()
            ->filter(static fn (Agent $agent): bool => $agent->stopped_with_actor_id->isEmpty())
            ->filter(fn (): bool => $this->runners->claimingRunnerOf($actorId)
                ->map(static fn (AgentRunner $runner): bool => $runner->canRestart($actorId))
                ->getOrElse(true));
    }

    /**
     * Whether a try could start the agent now; always for one the journal runs itself.
     *
     * @param  string  $actorId
     * @return bool
     */
    public function canStartNow(string $actorId): bool
    {
        return $this->runners->claimingRunnerOf($actorId)
            ->map(static fn (AgentRunner $runner): bool => $runner->canRestartNow($actorId))
            ->getOrElse(true);
    }
}
