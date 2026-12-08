<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents\Resolvers;

use App\Agents\Models\Agent;
use App\Agents\Resources\AgentSessionResource;
use App\Drivers\DriverKey;
use App\Drivers\DriverService;
use App\Http\Pages\Agents\Data\AgentRunFactList;
use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Agents\AgentsRequest;
use App\Http\View\Agents\AgentListItemData;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\NewestRunningSessionResolver;
use App\States\AgentState;
use App\States\Contracts\Work\CurrentState;
use App\States\Data\StackTarget;
use App\States\StopHoldState;
use Illuminate\Container\Attributes\Scoped;
use Spatie\LaravelData\Optional;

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
        private readonly CurrentState $states,
    ) {}

    protected function resolveValue(): AgentRunFactList
    {
        $agent = $this->agentWithSession();
        $resource = $agent->asResource();
        $session = $agent->latestSession?->asResource();
        $liveSession = NewestRunningSessionResolver::of($resource->id)->resolve()->getOrElse(null);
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
            'stopHoldId' => $this->stopHoldId($liveSession),
        ]);
    }

    private function stopHoldId(AgentSessionResource|null $session = null): string|Optional
    {
        if ($session === null) {
            return Optional::create();
        }

        $target = new StackTarget($session->agentId, $session->id);
        $hold = $this->states->of($target, StopHoldState::TYPE)->getOrElse(null)?->state;

        if ($this->hasStopHoldId($hold)) {
            return $hold->holdId();
        }

        return Optional::create();
    }

    private function driverLabelOf(DriverKey|null $driverKey = null): string|null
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

    /** @phpstan-assert-if-true =\App\States\StopHoldState $hold */
    private function hasStopHoldId(AgentState|null $hold = null): bool
    {
        return $hold instanceof StopHoldState && $hold->holdId() !== '';
    }
}
