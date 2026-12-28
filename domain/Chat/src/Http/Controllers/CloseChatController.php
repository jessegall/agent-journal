<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Chat\Http\Requests\ChatCloseRequest;
use Domain\Chat\Support\BrowserChats;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Closes the tab of a chat in this browser until the viewer opens the chat again; a browser that starts later begins
 * without it too.
 */
final readonly class CloseChatController
{
    public function __construct(
        private InboxesApi $inboxes,
        private BrowserChats $browser,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Closes the tab and goes back.
     */
    public function __invoke(ChatCloseRequest $request): RedirectResponse
    {
        $this->browser->close($this->current->actor(), $request->recordId());

        $this->inboxes->hide($request->recordId());

        return $this->redirect->back();
    }
}
