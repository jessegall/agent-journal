<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\CurrentActor;
use Domain\Chat\Http\Requests\ChatUploadRequest;
use Domain\Core\Inboxes\InboxesStore;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class DownloadChatUploadController
{
    public function __construct(private InboxesStore $inboxes, private CurrentActor $current) {}

    /**
     * Sends a file given in the chat to a member of it, under the file's own name.
     */
    public function __invoke(ChatUploadRequest $request): StreamedResponse
    {
        return $this->inboxes->uploadOf($this->current->actor(), $request->inboxId(), $request->uploadId())->download();
    }
}
