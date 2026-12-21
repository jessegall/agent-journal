<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Drivers\DriverRegistry;
use App\Engine\Options\Option;
use Domain\Chat\Data\SubagentStateData;
use Domain\Chat\Support\SubagentFacts;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\SubagentProgress;
use Domain\Core\Agents\Http\Menus\SubagentMenu;
use Illuminate\Support\Collection;

/**
 * Reads how the subagents of an agent are doing now, in the words the chat shows them with.
 */
final readonly class SubagentStateReader
{
    public function __construct(
        private AgentsApi $agents,
        private DriverRegistry $drivers,
    ) {}

    /**
     * The state of each of the subagents, by its id; an agent that is no subagent is left out.
     *
     * @param  Collection<int, AgentContract>  $subagents
     * @return array<string, SubagentStateData>
     */
    public function statesOf(Collection $subagents): array
    {
        $agentsById = $subagents->keyBy('id');
        $states = [];

        foreach ($this->agents->subagentProgressOf($agentsById->keys()->all()) as $agentId => $progress) {
            $states[$agentId] = $this->stateOf($agentsById[$agentId], $progress);
        }

        return $states;
    }

    /**
     * How the subagent is doing.
     */
    private function stateOf(AgentContract $agent, SubagentProgress $progress): SubagentStateData
    {
        return new SubagentStateData(
            $agent->id,
            $progress->status,
            $progress->label(),
            SubagentFacts::of($agent, $this->drivers->markOf($agent->driver)->label),
            $progress->title,
            Option::when($progress->isRunning(), $progress->startedAt->toIso8601String()),
            SubagentMenu::reference($agent->id),
            $agent->isDismissed,
        );
    }
}
