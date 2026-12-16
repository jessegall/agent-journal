<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use Domain\Chat\Http\Requests\ChatUploadRequest;
use Domain\Core\Inboxes\InboxesApi;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class DownloadChatUploadController
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Sends a file given in the chat, under the file's own name.
     */
    public function __invoke(ChatUploadRequest $request): StreamedResponse
    {
        return $this->inboxes->uploadOf($request->inboxId(), $request->uploadId())->download();
    }
}
