<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Drivers\Contracts\DriverRegistry;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Plugins\Data\FindingAgentData;

/**
 * Reads the agents findings can be given to: each one no other agent started.
 */
final readonly class FindingAgentReader
{
    /**
     * The most agents offered, the newest ones.
     */
    private const int AGENT_MAXIMUM = 200;

    public function __construct(
        private AgentsApi $agents,
        private DriverRegistry $drivers,
        private CurrentActor $current,
        private JournalOwners $owners,
    ) {}

    /**
     * The agents, the newest first; none for a viewer who may only read.
     *
     * @return list<FindingAgentData>
     */
    public function read(): array
    {
        if (! $this->owners->includes($this->current->actor())) {
            return [];
        }

        return $this->agents->findMany(AgentFilters::main()->listed()->limit(self::AGENT_MAXIMUM))
            ->map(fn (AgentContract $agent): FindingAgentData => FindingAgentData::from([
                'value' => $agent->actorId,
                'label' => $agent->name,
                'mark' => $this->drivers->markOf($agent->driver),
            ]))
            ->values()
            ->all();
    }
}
