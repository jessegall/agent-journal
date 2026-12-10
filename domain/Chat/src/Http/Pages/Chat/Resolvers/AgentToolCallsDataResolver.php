<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Agents\Data\AgentToolCallsData;
use App\Deprecated\Http\Contracts\LiveSubject;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use Domain\Chat\Http\Requests\ChatAgentPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The newest tool calls of the agent the activity page is about, read again when that agent records a call.
 *
 * @extends PageDataResolver<AgentToolCallsData>
 */
#[Scoped]
final class AgentToolCallsDataResolver extends PageDataResolver implements LiveSubject
{
    public function __construct(private readonly ChatAgentPageRequest $request) {}

    protected function resolveValue(): AgentToolCallsData
    {
        return AgentToolCallsData::ofAgent(AgentResolver::one($this->request->targetId())->resolve());
    }

    public function liveSubject(): string
    {
        return $this->request->targetId();
    }
}
