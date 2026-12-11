<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\CurrentActor;
use Domain\Chat\ChatStore;
use Domain\Chat\Http\Requests\ChatUploadRequest;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class DownloadChatUploadController
{
    public function __construct(private ChatStore $chats, private CurrentActor $current) {}

    /**
     * Sends a file given in the chat to a member of it, under the file's own name.
     */
    public function __invoke(ChatUploadRequest $request): StreamedResponse
    {
        $upload = $this->chats->uploadOf($this->current->actor(), $request->inboxId(), $request->uploadId());

        return $upload->download();
    }
}
