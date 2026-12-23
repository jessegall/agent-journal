<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Chat\Http\Requests\ChatUnarchiveRequest;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Http\RedirectResponse;

/**
 * Brings a chat back from the archive to the list of chats.
 */
final readonly class UnarchiveChatController
{
    public function __construct(
        private InboxesApi $inboxes,
        private PageActionResponder $responder,
    ) {}

    /**
     * Takes the chat out of the archive and goes back with a notice.
     */
    public function __invoke(ChatUnarchiveRequest $request): RedirectResponse
    {
        $this->inboxes->unarchive($request->recordId());

        return $this->responder->backWithNotice(__('chat.controllers.unarchive_chat.invoke.back_with_notice'));
    }
}
