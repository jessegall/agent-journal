<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Chat\ChatStore;
use Domain\Chat\Http\Requests\ChatRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Marks every message of a chat read by the viewer, as the chat page does while it shows the chat.
 */
final readonly class ReadChatController
{
    public function __construct(
        private ChatStore $chats,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Records the viewer as a reader of the chat's unread messages and goes back.
     */
    public function __invoke(ChatRequest $request): RedirectResponse
    {
        $inboxId = $request->recordId();
        $this->chats->markChatRead($this->current->actor(), $inboxId);

        return $this->redirect->back();
    }
}
