<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use Domain\Chat\Data\AgentTerminalData;
use Domain\Chat\Data\TerminalCommandData;
use Domain\Chat\Http\Requests\ChatAgentPageRequest;
use Domain\Chat\Http\Resolvers\TerminalRunResolver;
use Domain\Chat\Support\ChatAgentCatalogue;
use Illuminate\Container\Attributes\Scoped;

/**
 * The terminal of the agent the chat's terminal page is about: the newest commands it ran, oldest first.
 *
 * @extends PageDataResolver<AgentTerminalData>
 */
#[Scoped]
final class AgentTerminalDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly ChatAgentPageRequest $request,
        private readonly ChatAgentCatalogue $agents,
    ) {}

    protected function resolveValue(): AgentTerminalData
    {
        $agentId = $this->request->targetId();
        $agent = $this->agents->visibleAgent($agentId);
        $runs = TerminalRunResolver::ofAgent($agentId)->resolve();
        $commands = [...$runs->reverse()->map(TerminalCommandData::commandOf(...))];

        return AgentTerminalData::from(['agentName' => $agent->name, 'commands' => $commands]);
    }
}
