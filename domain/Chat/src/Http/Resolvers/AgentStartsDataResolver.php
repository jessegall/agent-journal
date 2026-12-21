<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Options\Option;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\AgentStartsData;
use Override;

/**
 * Reads the agents that get ready for the first time in the chat, or could not start.
 *
 * @implements PageResolver<Option<AgentStartsData>>
 */
final readonly class AgentStartsDataResolver implements PageResolver
{
    public function __construct(private ChatRequest $request, private AgentsApi $agents) {}

    /**
     * @return Option<AgentStartsData>
     */
    #[Override]
    public function resolve(): Option
    {
        return $this->agents->startsIn($this->request->recordId());
    }
}
