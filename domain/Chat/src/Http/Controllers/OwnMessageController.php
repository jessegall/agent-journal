<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use Domain\Chat\Http\Requests\ChatMessageDeleteRequest;
use Domain\Chat\Http\Requests\ChatMessageUpdateRequest;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Changes and deletes a message its writer sent in a chat.
 */
final readonly class OwnMessageController
{
    public function __construct(private InboxesApi $inboxes, private Redirector $redirect) {}

    /**
     * Gives the message its new text and goes back.
     */
    public function update(ChatMessageUpdateRequest $request): RedirectResponse
    {
        $this->inboxes->updateMessage($request->inboxId(), $request->messageId(), $request->body());

        return $this->redirect->back();
    }

    /**
     * Deletes the message and goes back.
     */
    public function delete(ChatMessageDeleteRequest $request): RedirectResponse
    {
        $this->inboxes->deleteMessage($request->inboxId(), $request->messageId());

        return $this->redirect->back();
    }
}
