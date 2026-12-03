<?php

declare(strict_types=1);

namespace App\Http\Loaders\Agents;

use App\Actors\ActorReference;
use App\Agents\Resources\AgentToolCallDetailData;
use App\Agents\Data\AgentToolCallInput;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentToolCall;
use App\Projects\Exceptions\ModelMissing;

/**
 * What one call in an agent's tool call log sent and got back, read when its line is opened.
 */
final readonly class AgentToolCallLoader
{
    public function __invoke(AgentToolCallInput $input): AgentToolCallDetailData
    {
        $agent = ActorReference::of(
            Agent::findWithId($input->agentId)->getOrThrow(ModelMissing::for(Agent::class, $input->agentId)),
        );

        $orThrow = AgentToolCall::findOf($agent, $input->callId)
            ->getOrThrow(ModelMissing::for(AgentToolCall::class, $input->callId));

        return AgentToolCallDetailData::fromAgentToolCall(
            $orThrow,
        );
    }
}
