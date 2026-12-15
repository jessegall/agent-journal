<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Marks the messages of a chat the viewer was shown as read, and the chat as opened.
 */
final readonly class ReadChatController
{
    public function __construct(private InboxesApi $inboxes, private Redirector $redirect) {}

    /**
     * Records the viewer as a reader of the messages shown and goes back.
     */
    public function __invoke(ChatRequest $request): RedirectResponse
    {
        $this->inboxes->read($request->recordId(), $request->shownMessageIds());

        return $this->redirect->back();
    }
}
