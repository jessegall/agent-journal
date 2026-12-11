<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\ChatStore;
use Domain\Chat\Data\ChatFileEditData;
use Domain\Chat\Http\Requests\ChatRequest;

/**
 * Reads the file edits panel of the chat the address names.
 *
 * @implements PageResolver<list<ChatFileEditData>>
 */
final readonly class ChatFileEditsDataResolver implements PageResolver
{
    public function __construct(private ChatRequest $request, private ChatStore $chats) {}

    /**
     * The files the chat's agents changed, the newest first.
     *
     * @return list<ChatFileEditData>
     */
    public function resolve(): array
    {
        $inboxId = $this->request->recordId();

        return $this->chats->fileEditsOf($inboxId);
    }
}
