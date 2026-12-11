<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\ChatStore;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Http\Requests\ChatRequest;

/**
 * The messages and marks of the chat the address names, in the order they happened.
 *
 * @implements PageResolver<list<ChatEntryData>>
 */
final readonly class ChatEntriesDataResolver implements PageResolver
{
    public function __construct(
        private ChatRequest $request,
        private ChatStore $chats,
        private CurrentActor $current,
    ) {}

    /**
     * The chat's entries as the viewer sees them, oldest first.
     *
     * @return list<ChatEntryData>
     */
    public function resolve(): array
    {
        $inboxId = $this->request->recordId();

        return $this->chats->entriesOf($inboxId, $this->current->actor());
    }
}
