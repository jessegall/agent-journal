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
 * Says which runs belonged to a subagent that is over, so nothing uses the containers it started any more, and which
 * copies of a project no subagent comes back to. An agent a user talks with is never among them.
 */
final readonly class EndedSubagentReader
{
    /**
     * The minutes the program of a subagent has to be gone, as it may be started again.
     */
    private const int SETTLE_MINUTES = 5;

    public function __construct(private AgentsApi $agents, private DriverRunStore $runs) {}

    /**
     * Those of the runs whose subagent has no program any more, in this run or in a later one.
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
            ->subagentsGoneSince(now()->subMinutes(self::SETTLE_MINUTES))
            ->pluck('agent_actor_id')
            ->all();

        return array_keys(array_intersect($actorIds, $goneActorIds));
    }

    /**
     * Those of the branches whose subagent is dismissed or deleted and has no program any more. The copy of one that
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
            ->subagentsGoneSince(now()->subMinutes(self::SETTLE_MINUTES))
            ->pluck('agent_actor_id', 'copy_branch')
            ->all();

        $filters = AgentFilters::forActors(array_values($actorIds))->undismissed();
        $shownActorIds = $this->agents->findMany($filters, new ActorIds());

        return array_keys(array_diff($actorIds, $shownActorIds));
    }
}
