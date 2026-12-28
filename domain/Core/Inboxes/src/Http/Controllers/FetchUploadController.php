<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http\Controllers;

use Domain\Core\Inboxes\Http\Requests\FetchUploadRequest;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Upload;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Sends a file of a message to the agent that was given its signed address.
 */
final readonly class FetchUploadController
{
    /**
     * The file as it was attached; missing once it was deleted.
     */
    public function __invoke(FetchUploadRequest $request): StreamedResponse
    {
        return Upload::queryUnder(Inbox::query())->whereKey($request->uploadId())->option()
            ->map(static fn (Upload $upload): StreamedResponse => $upload->asResource()->download())
            ->getOrThrow(new NotFoundHttpException());
    }
}
