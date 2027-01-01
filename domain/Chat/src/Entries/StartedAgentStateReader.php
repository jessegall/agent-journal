<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Drivers\DriverRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Chat\Data\StartedAgentStateData;
use Domain\Chat\Support\AccountLabelReader;
use Domain\Chat\Support\StartedAgentFactWriter;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\WorkProgresses;
use Domain\Core\Agents\Dto\WorkProgress;
use Domain\Core\Agents\Http\Menus\StartedAgentMenu;
use Domain\Core\Agents\InboxSubject;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Reads how the child agents of an agent are doing now, in the words the chat shows them with.
 */
#[Scoped]
final readonly class StartedAgentStateReader
{
    public function __construct(
        private AgentsApi $agents,
        private WorkProgresses $progress,
        private DriverRegistry $drivers,
        private AccountLabelReader $accounts,
    ) {}

    /**
     * The state of each of the child agents, by its id; an agent that is no child agent is left out.
     *
     * @param  Collection<int, AgentContract>  $children
     * @return array<string, StartedAgentStateData>
     */
    public function statesOf(Collection $children): array
    {
        $agentIds = $children->map(static fn (AgentContract $agent): string => $agent->id)->values()->all();
        $progresses = $this->agents->findMany(AgentFilters::all()->only($agentIds), $this->progress)->all();

        return $this->statesFrom($children, $progresses);
    }

    /**
     * The state of each of the child agents whose progress was read already, by its id.
     *
     * @param  Collection<int, AgentContract>  $children
     * @param  array<string, WorkProgress>  $progresses  by the id of the agent
     * @return array<string, StartedAgentStateData>
     */
    public function statesFrom(Collection $children, array $progresses): array
    {
        $agentsById = $children->keyBy('id');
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
     * How the child agent is doing.
     *
     * @param  AgentContract  $agent
     * @param  WorkProgress  $progress
     * @param  Option<string>  $account
     * @return StartedAgentStateData
     */
    private function stateOf(
        AgentContract $agent,
        WorkProgress $progress,
        Option $account = new None(),
    ): StartedAgentStateData {
        $driver = $this->drivers->markOf($agent->driver)->label;
        $facts = StartedAgentFactWriter::of($agent, $driver, $account);
        $workingSince = Option::when($progress->isRunning(), $progress->startedAt->toIso8601String());
        $chatId = $agent->originSubject->flatMap(InboxSubject::inboxIdOf(...));

        $labelHref = $chatId->flatMap(static fn (string $inboxId): Option => $progress->awaitedAgentId()->map(
            TalkAddress::ofStarted($inboxId, ?),
        ));

        return new StartedAgentStateData(
            $agent->id,
            $progress->status,
            $progress->label(),
            $facts,
            $progress->title,
            $workingSince,
            StartedAgentMenu::reference($agent->id),
            $agent->isDismissed,
            $labelHref,
        );
    }
}
