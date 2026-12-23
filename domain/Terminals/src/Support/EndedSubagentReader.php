<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Sessions\Models\DriverRun;
use Domain\Terminals\Models\TerminalChat;

/**
 * Says which runs belonged to a subagent that is over, so nothing uses the containers it started any more. An agent a
 * user talks with is never among them.
 */
final readonly class EndedSubagentReader
{
    /**
     * The minutes the program of a subagent has to be gone, as it may be started again.
     */
    private const int SETTLE_MINUTES = 5;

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

        $actorIds = DriverRun::query()->whereKey($runIds)->pluck('actor_id', 'id')->all();

        $goneActorIds = TerminalChat::query()
            ->forAgents(array_values(array_unique($actorIds)))
            ->subagentsGoneSince(now()->subMinutes(self::SETTLE_MINUTES))
            ->pluck('agent_actor_id')
            ->all();

        return array_keys(array_intersect($actorIds, $goneActorIds));
    }
}
