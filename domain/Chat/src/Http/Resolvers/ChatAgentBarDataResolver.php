<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\ChatStore;
use Domain\Chat\Data\ChatAgentBarData;
use Domain\Chat\Http\Requests\ChatRequest;

/**
 * The bar under the chat's composer: what its agent is doing and the agent its menu opens.
 *
 * @implements PageResolver<ChatAgentBarData>
 */
final readonly class ChatAgentBarDataResolver implements PageResolver
{
    public function __construct(private ChatRequest $request, private ChatStore $chats) {}

    /**
     * The chat's agent bar.
     */
    public function resolve(): ChatAgentBarData
    {
        return $this->chats->agentBarOf($this->request->recordId());
    }
}
