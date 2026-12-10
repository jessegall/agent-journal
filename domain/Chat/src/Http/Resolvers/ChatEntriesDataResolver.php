<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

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
    public function __construct(private ChatRequest $request, private ChatStore $chats) {}

    /**
     * The chat's entries, oldest first.
     *
     * @return list<ChatEntryData>
     */
    public function resolve(): array
    {
        return $this->chats->entriesOf($this->request->recordId());
    }
}
