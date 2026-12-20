<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Pins the viewer's tab of a chat, so it stands first and is always shown.
 */
final readonly class PinChatTabController
{
    public function __construct(private InboxesApi $inboxes, private Redirector $redirect) {}

    /**
     * Changes the tab and goes back.
     */
    public function __invoke(ChatRequest $request): RedirectResponse
    {
        $this->inboxes->pin($request->recordId());

        return $this->redirect->back();
    }
}
