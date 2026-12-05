<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Agents\Data\AgentToolCallsData;
use App\Agents\Models\Agent;
use App\Http\Contracts\LiveSubject;
use App\Http\Pages\Resolver;
use Domain\Chat\Http\Requests\ChatAgentPageRequest;

/**
 * The newest tool calls of the agent the activity page is about, read again when that agent records a call.
 *
 * @extends Resolver<AgentToolCallsData>
 */
final class AgentToolCallsResolver extends Resolver implements LiveSubject
{
    public function __construct(private readonly ChatAgentPageRequest $request) {}

    public function resolve(): AgentToolCallsData
    {
        return AgentToolCallsData::ofAgent(Agent::findRequired($this->request->targetId()));
    }

    public function liveSubject(): string
    {
        return $this->request->targetId();
    }
}
