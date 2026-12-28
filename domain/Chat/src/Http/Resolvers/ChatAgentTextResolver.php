<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Options\Option;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Contracts\ConversationChat;
use Domain\Chat\Data\ChatAgentTextData;
use Domain\Chat\Support\ChatAgentTextReader;
use Override;

/**
 * What the chat's agent is writing when its page opens, to which the page adds the words that follow; none while the
 * agent is not at work.
 *
 * @implements PageResolver<Option<ChatAgentTextData>>
 */
final readonly class ChatAgentTextResolver implements PageResolver
{
    public function __construct(
        private ConversationChat $chat,
        private ChatAgentTextReader $texts,
    ) {}

    /**
     * @return Option<ChatAgentTextData>
     */
    #[Override]
    public function resolve(): Option
    {
        return $this->texts->textIn($this->chat->recordId());
    }
}
