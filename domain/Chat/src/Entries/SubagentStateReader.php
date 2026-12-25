<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Drivers\DriverRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Chat\Data\SubagentStateData;
use Domain\Chat\Support\AccountLabelReader;
use Domain\Chat\Support\SubagentFactWriter;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\SubagentProgress;
use Domain\Core\Agents\Http\Menus\SubagentMenu;
use Domain\Core\Agents\SubagentProgresses;
use Illuminate\Support\Collection;

/**
 * Reads how the subagents of an agent are doing now, in the words the chat shows them with.
 */
final readonly class SubagentStateReader
{
    public function __construct(
        private AgentsApi $agents,
        private SubagentProgresses $progress,
        private DriverRegistry $drivers,
        private AccountLabelReader $accounts,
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
        $agentIds = $subagents->map(static fn (AgentContract $agent): string => $agent->id)->values()->all();
        $progresses = $this->agents->findMany(AgentFilters::all()->only($agentIds), $this->progress)->all();
        $accounts = $this->accounts->labelsOf($agentsById->only(array_keys($progresses)));
        $states = [];

        foreach ($progresses as $agentId => $progress) {
            $states[$agentId] = $this->stateOf(
                $agentsById[$agentId],
                $progress,
                Option::fromArraysValue($accounts, $agentId),
            );
        }

        return $states;
    }

    /**
     * How the subagent is doing.
     *
     * @param  AgentContract  $agent
     * @param  SubagentProgress  $progress
     * @param  Option<string>  $account
     * @return SubagentStateData
     */
    private function stateOf(
        AgentContract $agent,
        SubagentProgress $progress,
        Option $account = new None(),
    ): SubagentStateData {
        $driver = $this->drivers->markOf($agent->driver)->label;
        $facts = SubagentFactWriter::of($agent, $driver, $account);
        $workingSince = Option::when($progress->isRunning(), $progress->startedAt->toIso8601String());

        return new SubagentStateData(
            $agent->id,
            $progress->status,
            $progress->label(),
            $facts,
            $progress->title,
            $workingSince,
            SubagentMenu::reference($agent->id),
            $agent->isDismissed,
        );
    }
}
