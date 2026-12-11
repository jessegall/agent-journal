<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Chat\ChatStore;
use Domain\Chat\Http\Requests\CreateChatRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Starts a new chat with a new agent on the viewer's choices, and opens it.
 */
final readonly class CreateChatController
{
    public function __construct(
        private ChatStore $chats,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Creates the chat and goes to its page.
     */
    public function __invoke(CreateChatRequest $request): RedirectResponse
    {
        $actor = $this->current->actor();
        $chat = $this->chats->createChat($actor, $request->accountId(), $request->chat(), $request->projectId());

        return $this->redirect->route('chats.show', $chat->id);
    }
}
