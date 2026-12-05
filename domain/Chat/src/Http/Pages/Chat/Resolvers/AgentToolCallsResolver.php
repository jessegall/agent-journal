<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Agents\Data\AgentToolCallsData;
use App\Agents\Models\Agent;
use App\Http\Pages\Resolver;
use Domain\Chat\Http\Requests\ChatAgentPageRequest;

/**
 * The newest tool calls of the agent the chat's activity page is about.
 *
 * @extends Resolver<AgentToolCallsData>
 */
final class AgentToolCallsResolver extends Resolver
{
    public function __construct(private readonly ChatAgentPageRequest $request) {}

    public function resolve(): AgentToolCallsData
    {
        return AgentToolCallsData::ofAgent(Agent::findRequired($this->request->targetId()));
    }
}
