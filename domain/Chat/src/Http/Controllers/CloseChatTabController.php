<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use Domain\Chat\Http\Requests\ChatCloseRequest;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Closes the viewer's tab of a chat; the chat opens as a tab again when the viewer opens it.
 */
final readonly class CloseChatTabController
{
    public function __construct(
        private InboxesApi $inboxes,
        private Redirector $redirect,
    ) {}

    /**
     * Closes the chat's tab for the viewer and goes back.
     */
    public function __invoke(ChatCloseRequest $request): RedirectResponse
    {
        $this->inboxes->hide($request->recordId());

        return $this->redirect->back();
    }
}
