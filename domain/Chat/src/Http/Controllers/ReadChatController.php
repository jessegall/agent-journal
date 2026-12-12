<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Marks every message of a chat read by the viewer, as the chat page does while it shows the chat.
 */
final readonly class ReadChatController
{
    public function __construct(private InboxesApi $inboxes, private Redirector $redirect) {}

    /**
     * Records the viewer as a reader of the chat and goes back.
     */
    public function __invoke(ChatRequest $request): RedirectResponse
    {
        $this->inboxes->read($request->recordId());

        return $this->redirect->back();
    }
}
