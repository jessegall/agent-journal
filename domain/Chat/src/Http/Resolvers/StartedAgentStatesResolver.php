<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Contracts\ConversationChat;
use Domain\Chat\Data\StartedAgentStateData;
use Domain\Chat\Support\ChildStatesReader;
use Override;

/**
 * Reads how the child agents are doing that the agent of the chat started last.
 *
 * @implements PageResolver<list<StartedAgentStateData>>
 */
final readonly class StartedAgentStatesResolver implements PageResolver
{
    public function __construct(private ConversationChat $chat, private ChildStatesReader $states) {}

    /**
     * {@inheritDoc}
     *
     * @return list<StartedAgentStateData>
     */
    #[Override]
    public function resolve(): array
    {
        return $this->states->statesIn($this->chat->recordId());
    }
}
