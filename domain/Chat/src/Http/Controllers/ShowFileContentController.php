<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use Domain\Chat\Http\Requests\FileContentRequest;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sends a file of one of the viewer's chats for its preview to show: an image or a PDF in place, any other file as a
 * download.
 */
final readonly class ShowFileContentController
{
    /**
     * Sends the file the address names.
     */
    public function __invoke(FileContentRequest $request): StreamedResponse
    {
        return $request->record()->show();
    }
}
