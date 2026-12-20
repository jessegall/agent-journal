<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Options\Option;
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
        $filters = UploadFilters::inInbox($request->inboxId());

        return Option::fromValue($this->inboxes->findUploads($filters->only($request->uploadId()))->first())
            ->getOrThrow(new NotFoundHttpException())
            ->download();
    }
}
