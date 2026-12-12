<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatAgentActivityData;

/**
 * The agent activity a chat page starts with: no commands, until the first broadcast delivers the latest ones.
 *
 * @implements PageResolver<list<ChatAgentActivityData>>
 */
final readonly class ChatAgentActivityDataResolver implements PageResolver
{
    /**
     * @return list<ChatAgentActivityData>
     */
    public function resolve(): array
    {
        return [];
    }
}
