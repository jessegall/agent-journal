<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatAgentActivityData;

/**
 * The agent activity a chat page starts with: none, until the first broadcast delivers one.
 *
 * @implements PageResolver<ChatAgentActivityData>
 */
final readonly class ChatAgentActivityDataResolver implements PageResolver
{
    public function resolve(): ChatAgentActivityData
    {
        return ChatAgentActivityData::none();
    }
}
