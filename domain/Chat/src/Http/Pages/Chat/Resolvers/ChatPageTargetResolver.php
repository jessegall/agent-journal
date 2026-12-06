<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Agents\Models\Agent;
use App\Http\Pages\PageDataResolver;
use App\Resolvers\Agents\AgentResolver;
use Domain\Chat\Data\ChatPageTargetData;
use Domain\Chat\Http\Requests\ChatAgentPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The agent the address of a child page of the chat names.
 *
 * @extends PageDataResolver<ChatPageTargetData>
 */
#[Scoped]
final class ChatPageTargetResolver extends PageDataResolver
{
    public function __construct(private readonly ChatAgentPageRequest $request) {}

    protected function resolveValue(): ChatPageTargetData
    {
        $agent = AgentResolver::oneById($this->request->targetId())->resolve()->asResource();

        return new ChatPageTargetData($agent->id, $agent->name);
    }
}
