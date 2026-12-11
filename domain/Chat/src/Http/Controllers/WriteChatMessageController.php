<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Chat\ChatStore;
use Domain\Chat\Http\Requests\WriteChatMessageRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Writes a message in a chat as the current actor; an agent in the chat answers on its own.
 */
final readonly class WriteChatMessageController
{
    public function __construct(
        private ChatStore $chats,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Writes the actor's message in the chat's inbox and goes back.
     */
    public function __invoke(WriteChatMessageRequest $request): RedirectResponse
    {
        $actor = $this->current->actor();
        $answersMessageId = $request->answersMessageId();
        $this->chats->writeMessage($actor, $request->inboxId(), $request->body(), $answersMessageId, $request->files());

        return $this->redirect->back();
    }
}
