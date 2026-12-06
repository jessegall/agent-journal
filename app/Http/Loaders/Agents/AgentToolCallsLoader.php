<?php

declare(strict_types=1);

namespace App\Http\Loaders\Agents;

use App\Agents\Data\AgentToolCallsData;
use App\Agents\Data\AgentToolCallsInput;
use App\Agents\Models\Agent;
use App\Resolvers\Agents\AgentResolver;

/**
 * An agent's tool call log, newest first, read when its log is opened from the agent's menu; an agent the viewer
 * cannot see has no log to read.
 */
final readonly class AgentToolCallsLoader
{
    public function __invoke(AgentToolCallsInput $input): AgentToolCallsData
    {
        return AgentToolCallsData::ofAgent(AgentResolver::oneById($input->agentId)->resolve());
    }
}
