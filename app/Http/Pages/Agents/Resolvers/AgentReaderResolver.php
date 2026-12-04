<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents\Resolvers;

use App\Agents\AgentRecordListService;
use App\Agents\Data\AgentRecordListData;
use App\Agents\Data\AgentSessionRowData;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Drivers\DriverService;
use App\Http\Contracts\AgentConversationOpening;
use App\Http\Pages\Agents\AgentListItem;
use App\Http\Pages\Agents\AgentReader;
use App\Http\Pages\Agents\AgentsPage;
use App\Http\Pages\ListPage\Data\ListPageRowData;
use App\Http\Pages\ListPage\Data\PageActionSetData;
use App\Http\Pages\Resolver;
use App\Http\Requests\Agents\AgentsRequest;
use Spatie\LaravelData\Optional;

/**
 * The agent the address names, read beside the Agents list, or nothing when the address names none.
 *
 * @extends Resolver<AgentReader|Optional>
 */
final class AgentReaderResolver extends Resolver
{
    public function __construct(
        private readonly AgentsRequest $request,
        private readonly DriverService $drivers,
        private readonly AgentListItem $items,
        private readonly AgentRecordListService $recordLists,
        private readonly AgentConversationOpening $conversations,
    ) {}

    public function resolve(): AgentReader|Optional
    {
        if (! $this->request->isShowingOne()) {
            return Optional::create();
        }

        $agent = Agent::findRequired($this->request->shownAgentId());
        $agent->loadMissing(['latestSession', 'project']);
        $resource = $agent->asResource();
        $session = $agent->latestSession?->asResource();
        $sessions = array_map($this->sessionRowOf(...), AgentSession::findHistoryOf($resource->id));
        $subagents = array_map($this->subagentRowOf(...), Agent::findSubagentsOf($resource->id));
        $lists = $this->listsOf($resource->id);
        $project = $this->items->projectOf($agent);
        $liveSessionId = $this->liveSessionIdOf($resource->id);
        $driverLabel = $this->driverLabelOf($agent);
        $parentName = $this->parentNameOf($agent);
        $actions = $this->actionsOf($resource->id);

        return new AgentReader(
            id: $resource->id,
            name: $resource->name,
            isRetired: $resource->retiredAt !== null,
            sessionId: $liveSessionId,
            sessionDriver: $session?->driverKey,
            sessionDriverLabel: $driverLabel,
            sessionModel: $session?->model,
            sessionEffort: $session?->effort,
            project: $project,
            profileKey: $resource->profileKey,
            startedBy: $parentName,
            createdAt: $resource->createdAt,
            lastWorkedAt: $resource->updatedAt,
            sessions: $sessions,
            subagents: $subagents,
            lists: $lists,
            actions: $actions,
        );
    }

    /**
     * The list tabs the domains offer, each with how many records the agent has in it.
     *
     * @return list<AgentRecordListData>
     */
    private function listsOf(string $agentId): array
    {
        $lists = [];

        foreach ($this->recordLists->all() as $list) {
            $lists[] = AgentRecordListData::ofAgent($list, $agentId);
        }

        return $lists;
    }

    /**
     * The reader's header actions: the way to open a conversation with the agent, when there is one.
     */
    private function actionsOf(string $agentId): PageActionSetData
    {
        $opening = $this->conversations->openingOf($agentId);

        if ($opening === null) {
            return new PageActionSetData();
        }

        return PageActionSetData::led($opening);
    }

    private function liveSessionIdOf(string $agentId): string|null
    {
        $session = AgentSession::findLiveOf($agentId);

        if ($session === null) {
            return null;
        }

        return $session->asResource()->id;
    }

    private function driverLabelOf(Agent $agent): string|null
    {
        $session = $agent->latestSession;

        if ($session === null) {
            return null;
        }

        return $this->drivers->get($session->driver_key)->label();
    }

    private function parentNameOf(Agent $agent): string|null
    {
        if ($agent->parent_agent_id === null) {
            return null;
        }

        return Agent::findRequired($agent->parent_agent_id)->name;
    }

    private function sessionRowOf(AgentSession $session): AgentSessionRowData
    {
        $resource = $session->asResource();
        $driverLabel = $this->drivers->get($resource->driverKey)->label();

        return AgentSessionRowData::fromSession($resource, $driverLabel);
    }

    private function subagentRowOf(Agent $agent): ListPageRowData
    {
        $href = route(AgentsPage::AGENT_ROUTE, ['agent' => $agent->id], false);

        return $this->items->of($agent, $href);
    }
}
