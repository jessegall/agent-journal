<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Processes\Models\ProcessRun;
use App\Sessions\Contracts\AgentDirectory;
use App\Support\HomeAgent;

/**
 * The process runs the viewer may see in a chat: its own, and those of the agents it can see, whose chats show what
 * they ran; inbox membership alone grants nothing. Each run is read with its parts.
 */
final readonly class VisibleRuns
{
    public function __construct(private AgentDirectory $agents) {}

    /**
     * The visible runs among these ids.
     *
     * @param  list<string>  $ids
     * @return list<ProcessRun>
     */
    public function among(array $ids): array
    {
        $runs = ProcessRun::query()->acrossActors()->withAllParts()->whereKey($ids)->limit(count($ids))->get();
        $ownRunIds = ProcessRun::query()->whereKey($ids)->limit(count($ids))->pluck('id')->all();
        $agentIds = array_values(array_unique(array_filter($runs->pluck('actor_id')->all())));
        $seenAgentIds = array_map(fn (HomeAgent $agent) => $agent->agentId, $this->agents->visibleAmong($agentIds));
        $visible = [];

        foreach ($runs as $run) {
            if (in_array($run->id, $ownRunIds, true) || in_array($run->actor_id, $seenAgentIds, true)) {
                $visible[] = $run;
            }
        }

        return $visible;
    }
}
