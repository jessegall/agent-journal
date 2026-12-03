<?php

declare(strict_types=1);

namespace App\Http\Loaders\Agents;

use App\Actors\ActorReference;
use App\Agents\Data\AgentToolCallsInput;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentToolCall;
use App\Agents\Resources\AgentToolCallsData;
use App\Projects\Exceptions\ModelMissing;

/**
 * An agent's tool call log, newest first, read when its log is opened from the agent's menu; an agent the viewer
 * cannot see has no log to read.
 */
final readonly class AgentToolCallsLoader
{
    public function __invoke(AgentToolCallsInput $input): AgentToolCallsData
    {
        $agent = Agent::findWithId($input->agentId)->getOrThrow(ModelMissing::for(Agent::class, $input->agentId));

        return AgentToolCallsData::fromAgentToolCalls($agent, AgentToolCall::findNewestOf(ActorReference::of($agent)));
    }
}
