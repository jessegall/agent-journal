<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use Closure;
use Domain\Chat\Http\Requests\ChatMessageAddReactionRequest;
use Domain\Chat\Http\Requests\ChatMessageRemoveReactionRequest;
use Domain\Chat\Http\Requests\ChatReactionRequest;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Enums\Reaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

final readonly class ChatReactionController
{
    public function __construct(
        private Redirector $redirect,
        private InboxesApi $inboxes,
    ) {}

    /**
     * Gives the message the viewer's reaction and goes back.
     */
    public function add(ChatMessageAddReactionRequest $request): RedirectResponse
    {
        return $this->changeReaction($request, $this->inboxes->addReaction(...));
    }

    /**
     * Takes the viewer's reaction from the message and goes back.
     */
    public function remove(ChatMessageRemoveReactionRequest $request): RedirectResponse
    {
        return $this->changeReaction($request, $this->inboxes->removeReaction(...));
    }

    /**
     * Makes the change and goes back.
     *
     * @param  ChatReactionRequest  $request
     * @param  Closure(string, string, Reaction): MessageHeader  $change
     * @return RedirectResponse
     */
    private function changeReaction(ChatReactionRequest $request, Closure $change): RedirectResponse
    {
        $change($request->inboxId(), $request->messageId(), $request->reaction());

        return $this->redirect->back();
    }
}
