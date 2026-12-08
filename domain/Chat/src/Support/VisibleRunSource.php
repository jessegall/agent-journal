<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Chat\Dtos\Support\ChatAgent;
use Illuminate\Support\Collection;

/**
 * The process runs the viewer may see in a chat: its own, and those of the agents it can see, whose chats show what
 * they ran; inbox membership alone grants nothing. Each run is read with its parts.
 */
final readonly class VisibleRunSource
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private ChatAgentCatalogue $agents,

    ) {}

    /**
     * The visible runs among these ids.
     *
     * @param  list<string>  $ids
     * @return list<ProcessRun>
     */
    public function among(array $ids): array
    {
        $withSegments = $this->run->withAllSegmentsAmong($ids);
        $runs = $withSegments->many()->resolve();
        $ownedRunIds = $this->run->callerIdsAmong($ids)->resolve();

        return $this->visibleOf($runs, $ownedRunIds);
    }

    /**
     * The runs the caller owns or whose agent it may see.
     *
     * @param  Collection<int, ProcessRun>  $runs
     * @param  array<array-key, mixed>  $ownedRunIds
     * @return list<ProcessRun>
     */
    private function visibleOf(Collection $runs, array $ownedRunIds): array
    {
        $seenAgentIds = $this->seenAgentIdsOf($runs);
        $visible = [];

        foreach ($runs as $run) {
            if ($this->includesRun($run, $ownedRunIds, $seenAgentIds)) {
                $visible[] = $run;
            }
        }

        return $visible;
    }

    /**
     * The ids of the runs' agents that the viewer may see.
     *
     * @param  Collection<int, ProcessRun>  $runs
     * @return list<string>
     */
    private function seenAgentIdsOf(Collection $runs): array
    {
        $agentIds = $this->agentIds($runs);
        $visible = $this->agents->visibleAmong($agentIds);

        return array_map(static fn (ChatAgent $agent) => $agent->agentId, $visible);
    }

    /**
     * @param  Collection<int, ProcessRun>  $runs
     * @return list<string>
     */
    private function agentIds(Collection $runs): array
    {
        $assigned = array_filter($runs->pluck('actor_id')->all());
        $unique = array_unique($assigned);

        return array_values($unique);
    }

    /**
     * @param  array<array-key, mixed>  $ownedRunIds
     * @param  array<array-key, mixed>  $seenAgentIds
     */
    private function includesRun(
        ProcessRun $run,
        array $ownedRunIds,
        array $seenAgentIds,
    ): bool {
        return in_array($run->id, $ownedRunIds, true) || in_array($run->actor_id, $seenAgentIds, true);
    }
}
