<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Agents\Data\AgentToolCallDetailData;
use App\Http\Pages\PageDataResolver;
use App\Resolvers\Agents\AgentToolCallResolver;
use Domain\Chat\Http\Requests\ChatAgentPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * What the tool call opened on the Activity page sent and got back, read only when its line is opened.
 *
 * @extends PageDataResolver<AgentToolCallDetailData>
 */
#[Scoped]
final class ToolCallResolver extends PageDataResolver
{
    public function __construct(private readonly ChatAgentPageRequest $request) {}

    protected function resolveValue(): AgentToolCallDetailData
    {
        $call = AgentToolCallResolver::requiredFor($this->request->targetId(), $this->request->toolCallId())->resolve();

        return AgentToolCallDetailData::from($call);
    }
}
