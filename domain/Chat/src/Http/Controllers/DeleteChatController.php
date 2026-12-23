<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Chat\Http\Requests\ChatDeleteRequest;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Http\RedirectResponse;

/**
 * Deletes a chat with its messages.
 */
final readonly class DeleteChatController
{
    public function __construct(
        private InboxesApi $inboxes,
        private PageActionResponder $responder,
    ) {}

    /**
     * Deletes the chat and goes back with a notice, to the list of chats when its own page was open.
     */
    public function __invoke(ChatDeleteRequest $request): RedirectResponse
    {
        $this->inboxes->delete($request->recordId());

        return $this->responder->afterDelete(
            $request->recordId(),
            __('chat.controllers.delete_chat.invoke.after_delete'),
        );
    }
}
