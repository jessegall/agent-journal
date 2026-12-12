<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Responses\PageActionResponder;
use Domain\Core\Inboxes\InboxesStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Moves a file given in one of the viewer's chats to the shared folder, so every agent's container sees it.
 */
final readonly class ShareChatUploadController
{
    public function __construct(
        private InboxesStore $inboxes,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Shares the file and goes back with a notice.
     */
    public function __invoke(Request $request, string $inbox, string $upload): RedirectResponse
    {
        $this->inboxes->shareUpload($this->current->actor(), $inbox, $upload);

        return $this->responder->backWithNotice('Moved to the shared folder.');
    }
}
