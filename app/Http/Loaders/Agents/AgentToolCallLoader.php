<?php

declare(strict_types=1);

namespace App\Http\Loaders\Agents;

use App\Resolvers\Agents\AgentResolver;
use App\Agents\Data\AgentToolCallDetailData;
use App\Agents\Data\AgentToolCallInput;
use App\Support\Resolver\Attributes\Resolver;

/**
 * What one call in an agent's tool call log sent and got back, read when its line is opened.
 */
final readonly class AgentToolCallLoader
{
    public function __construct(

        // ----------[ Resolvers ]----------


    ) {}

    public function __invoke(AgentToolCallInput $input): AgentToolCallDetailData
    {
        return AgentToolCallDetailData::from(AgentResolver::one($input->agentId)->resolve()->toolCall($input->callId));
    }
}
