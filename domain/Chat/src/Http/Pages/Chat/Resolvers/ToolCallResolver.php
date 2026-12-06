<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Agents\Data\AgentToolCallDetailData;
use App\Agents\Models\AgentToolCall;
use App\Http\Pages\Resolver;
use Domain\Chat\Http\Requests\ChatAgentPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * What the tool call opened on the Activity page sent and got back, read only when its line is opened.
 *
 * @extends Resolver<AgentToolCallDetailData>
 */
#[Scoped]
final class ToolCallResolver extends Resolver
{
    public function __construct(private readonly ChatAgentPageRequest $request) {}

    protected function resolveValue(): AgentToolCallDetailData
    {
        $call = AgentToolCall::findRequiredOf($this->request->targetId(), $this->request->toolCallId());

        return AgentToolCallDetailData::from($call);
    }
}
