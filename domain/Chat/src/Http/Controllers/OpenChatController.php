<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Records that the viewer opened a chat.
 */
final readonly class OpenChatController
{
    public function __construct(private InboxesApi $inboxes, private Redirector $redirect) {}

    /**
     * Shows the chat among the viewer's open tabs, as the one opened last, and goes back.
     */
    public function __invoke(ChatRequest $request): RedirectResponse
    {
        $this->inboxes->open($request->recordId());

        return $this->redirect->back();
    }
}
