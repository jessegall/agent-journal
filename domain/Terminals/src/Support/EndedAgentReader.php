<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Domains\ActorIds;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Terminals\Models\TerminalChat;

/**
 * Says which runs of work that ends with a report are over, so nothing uses what they started in containers any more,
 * and which of their copies of a project no agent comes back to. A chat of a user is never among them.
 */
final readonly class EndedAgentReader
{
    /**
     * The minutes the program of an agent has to be gone, as it may be started again.
     */
    private const int SETTLE_MINUTES = 5;

    public function __construct(private AgentsApi $agents, private DriverRunStore $runs) {}

    /**
     * Those of the runs whose agent has no program any more, in this run or in a later one, and no child agent at work.
     *
     * @param  list<string>  $runIds
     * @return list<string>
     */
    public function endedAmong(array $runIds): array
    {
        if ($runIds === []) {
            return [];
        }

        $actorIds = $this->runs->findManyById($runIds)
            ->map(static fn (DriverRunContract $run): string => $run->actorId)
            ->all();

        $goneActorIds = TerminalChat::query()
            ->forAgents(array_values(array_unique($actorIds)))
            ->reportingGoneSince(now()->subMinutes(self::SETTLE_MINUTES))
            ->pluck('agent_actor_id')
            ->values()
            ->all();

        if ($goneActorIds === []) {
            return [];
        }

        // A child agent that still works may use what its parent started.
        $busyActorIds = TerminalChat::query()
            ->forChildrenOfAny($goneActorIds)
            ->connected()
            ->toBase()
            ->pluck('parent_actor_id')
            ->all();

        return array_keys(array_intersect($actorIds, array_diff($goneActorIds, $busyActorIds)));
    }

    /**
     * Those of the branches whose agent is dismissed or deleted and has no program any more. The copy of one that
     * may get work again is never among them, however long it waits.
     *
     * @param  list<string>  $branches
     * @return list<string>
     */
    public function unusedCopiesAmong(array $branches): array
    {
        if ($branches === []) {
            return [];
        }

        $actorIds = TerminalChat::query()
            ->onBranches($branches)
            ->reportingGoneSince(now()->subMinutes(self::SETTLE_MINUTES))
            ->pluck('agent_actor_id', 'copy_branch')
            ->all();

        $filters = AgentFilters::forActors(array_values($actorIds))->undismissed();
        $shownActorIds = $this->agents->findMany($filters, new ActorIds());

        return array_keys(array_diff($actorIds, $shownActorIds));
    }
}
