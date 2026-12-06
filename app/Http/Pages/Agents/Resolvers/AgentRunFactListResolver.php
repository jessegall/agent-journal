<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents\Resolvers;

use App\Agents\Models\Agent;
use App\Drivers\DriverKey;
use App\Drivers\DriverService;
use App\Http\Pages\Agents\Data\AgentRunFactList;
use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Agents\AgentsRequest;
use App\Http\View\Agents\AgentListItemData;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * What the agent the address names runs on, and the facts about it, for its General tab.
 *
 * @extends PageDataResolver<AgentRunFactList>
 */
#[Scoped]
final class AgentRunFactListResolver extends PageDataResolver
{
    public function __construct(
        private readonly AgentsRequest $request,
        private readonly DriverService $drivers,
    ) {}

    protected function resolveValue(): AgentRunFactList
    {
        $agent = $this->agentWithSession();
        $resource = $agent->asResource();
        $session = $agent->latestSession?->asResource();
        $liveSession = AgentSessionResolver::liveResourceFor($resource->id)->resolve();
        $driverLabel = $this->driverLabelOf($session?->driverKey);
        $project = AgentListItemData::projectOf($agent);
        $parentName = $this->parentNameOf($agent);

        return AgentRunFactList::from([
            'id' => $resource->id,
            'name' => $resource->name,
            'sessionDriver' => $session?->driverKey,
            'sessionDetails' => [
                'sessionId' => $liveSession?->id,
                'sessionDriverLabel' => $driverLabel,
                'sessionModel' => $session?->model,
                'sessionEffort' => $session?->effort,
            ],
            'project' => $project,
            'profileKey' => $resource->profileKey,
            'startedBy' => $parentName,
            'createdAt' => $resource->createdAt,
            'lastWorkedAt' => $resource->updatedAt,
        ]);
    }

    private function driverLabelOf(DriverKey|null $driverKey): string|null
    {
        if ($driverKey === null) {
            return null;
        }

        return $this->drivers->get($driverKey)->label();
    }

    private function parentNameOf(Agent $agent): string|null
    {
        if ($agent->parent_agent_id === null) {
            return null;
        }

        return AgentResolver::one($agent->parent_agent_id)->resolve()->name;
    }

    private function agentWithSession(): Agent
    {
        $agent = AgentResolver::one($this->request->targetId())->resolve();
        $agent->loadMissing(['latestSession', 'project']);

        return $agent;
    }
}
