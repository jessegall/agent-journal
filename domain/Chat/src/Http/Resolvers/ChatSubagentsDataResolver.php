<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Drivers\Enums\ToolType;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\ChatStore;
use Domain\Chat\Data\ChatActivityData;
use Domain\Chat\Http\Requests\ChatRequest;

/**
 * Reads the subagents panel of the chat the address names.
 *
 * @implements PageResolver<list<ChatActivityData>>
 */
final readonly class ChatSubagentsDataResolver implements PageResolver
{
    public function __construct(private ChatRequest $request, private ChatStore $chats) {}

    /**
     * The subagents the chat's agents started, the newest first.
     *
     * @return list<ChatActivityData>
     */
    public function resolve(): array
    {
        $inboxId = $this->request->recordId();

        return $this->chats->toolCallsOf($inboxId, ToolType::Subagent);
    }
}
