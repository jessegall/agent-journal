<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Chat\Http\Requests\ChatArchiveRequest;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Http\RedirectResponse;

/**
 * Puts a chat in the archive, out of the list of chats.
 */
final readonly class ArchiveChatController
{
    public function __construct(
        private InboxesApi $inboxes,
        private PageActionResponder $responder,
    ) {}

    /**
     * Archives the chat and goes back with a notice.
     */
    public function __invoke(ChatArchiveRequest $request): RedirectResponse
    {
        $this->inboxes->archive($request->recordId());

        return $this->responder->backWithNotice(__('chat.controllers.archive_chat.invoke.back_with_notice'));
    }
}
