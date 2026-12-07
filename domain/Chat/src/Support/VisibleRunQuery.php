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
final readonly class VisibleRunQuery
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private ChatAgentReader $agents,

    ) {}

    /**
     * The visible runs among these ids.
     *
     * @param  list<string>  $ids
     * @return list<ProcessRun>
     */
    public function among(array $ids): array
    {
        $runs = $this->run->withAllSegmentsAmong($ids)->many()->resolve();
        $ownedRunIds = $this->run->callerIdsAmong($ids)->resolve();
        $agentIds = $this->agentIds($runs);
        $seenAgentIds = array_map(fn (ChatAgent $agent) => $agent->agentId, $this->agents->visibleAmong($agentIds));
        $visible = [];

        foreach ($runs as $run) {
            if ($this->alreadyIncludesRun($run, $ownedRunIds, $seenAgentIds)) {
                $visible[] = $run;
            }
        }

        return $visible;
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
    private function alreadyIncludesRun(
        \App\Processes\Models\ProcessRun $run,
        array $ownedRunIds,
        array $seenAgentIds,
    ): bool
    {
        return in_array($run->id, $ownedRunIds, true) || in_array($run->actor_id, $seenAgentIds, true);
    }
}
