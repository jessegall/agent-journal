<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Chat\Http\Requests\ChatUploadDeleteRequest;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Http\RedirectResponse;

/**
 * Deletes a file given in a chat.
 */
final readonly class DeleteChatUploadController
{
    public function __construct(
        private InboxesApi $inboxes,
        private PageActionResponder $responder,
    ) {}

    /**
     * Deletes the file and goes back with a notice, to the list of files when its own page was open.
     */
    public function __invoke(ChatUploadDeleteRequest $request, string $inbox, string $upload): RedirectResponse
    {
        $this->inboxes->deleteUpload($inbox, $upload);

        return $this->responder->afterDelete($upload, __('chat.controllers.delete_upload.invoke.after_delete'));
    }
}
