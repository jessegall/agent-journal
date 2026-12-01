<?php

declare(strict_types=1);

namespace App\Http\Loaders\Agents;

use App\Agents\Data\AgentToolCallsData;
use App\Agents\Data\AgentToolCallsInput;
use App\Exceptions\ModelMissing;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentToolCall;
use App\Support\ActorReference;

/**
 * An agent's tool call log, newest first, read when its log is opened from the agent's menu; an agent the viewer
 * cannot see has no log to read.
 */
final readonly class AgentToolCallsLoader
{
    public function __invoke(AgentToolCallsInput $input): AgentToolCallsData
    {
        $agent = ActorReference::of(
            Agent::findWithId($input->agentId)->getOrThrow(ModelMissing::for(Agent::class, $input->agentId)),
        );

        return AgentToolCallsData::fromAgentToolCalls(AgentToolCall::findNewestOf($agent));
    }
}
