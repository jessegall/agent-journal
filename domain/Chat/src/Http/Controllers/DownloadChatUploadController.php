<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use Domain\Chat\Http\Requests\ChatUploadRequest;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\UploadFilters;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final readonly class DownloadChatUploadController
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Sends a file given in the chat, under the file's own name.
     */
    public function __invoke(ChatUploadRequest $request): StreamedResponse
    {
        $here = UploadFilters::inInbox($request->inboxId());

        return $this->inboxes->findUpload($request->uploadId(), $here)
            ->getOrThrow(new NotFoundHttpException())
            ->download();
    }
}
