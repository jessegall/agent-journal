<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Chat\Http\Requests\WriteChatMessageRequest;
use Domain\Inboxes\Data\CreateMessageData;
use Domain\Inboxes\InboxesStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Writes a message in a chat as the current actor; an agent in the chat answers on its own.
 */
final readonly class WriteChatMessageController
{
    public function __construct(
        private InboxesStore $inboxes,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Writes the actor's message in the chat's inbox and goes back.
     */
    public function __invoke(WriteChatMessageRequest $request): RedirectResponse
    {
        $answersMessageId = $request->answersMessageId()->getOrElse(null);
        $message = new CreateMessageData($request->body(), $answersMessageId);
        $this->inboxes->createMessage($this->current->actor(), $request->inboxId(), $message);

        return $this->redirect->back();
    }
}
