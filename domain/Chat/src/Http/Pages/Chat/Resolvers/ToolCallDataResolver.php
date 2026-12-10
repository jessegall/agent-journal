<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Agents\Data\AgentToolCallDetailData;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use Domain\Chat\Http\Requests\ChatAgentPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * What the tool call opened on the Activity page sent and got back, read only when its line is opened.
 *
 * @extends PageDataResolver<AgentToolCallDetailData>
 */
#[Scoped]
final class ToolCallDataResolver extends PageDataResolver
{
    public function __construct(private readonly ChatAgentPageRequest $request) {}

    protected function resolveValue(): AgentToolCallDetailData
    {
        $agent = AgentResolver::one($this->request->targetId())->resolve();
        $call = $agent->getAgentToolCall($this->request->toolCallId());

        return AgentToolCallDetailData::from($call);
    }
}
