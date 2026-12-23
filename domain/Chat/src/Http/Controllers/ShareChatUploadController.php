<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Chat\Http\Requests\ChatUploadShareRequest;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Http\RedirectResponse;

/**
 * Moves a file given in one of the viewer's chats to the shared folder, so every agent's container sees it.
 */
final readonly class ShareChatUploadController
{
    public function __construct(
        private InboxesApi $inboxes,
        private PageActionResponder $responder,
    ) {}

    /**
     * Shares the file and goes back with a notice.
     */
    public function __invoke(ChatUploadShareRequest $request, string $inbox, string $upload): RedirectResponse
    {
        $this->inboxes->shareUpload($inbox, $upload);

        return $this->responder->backWithNotice(__('chat.controllers.share_upload.invoke.back_with_notice'));
    }
}
