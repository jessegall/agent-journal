<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Moves the viewer's tab of a chat between two other tabs.
 */
final readonly class MoveChatTabController
{
    public function __construct(private InboxesApi $inboxes, private Redirector $redirect) {}

    /**
     * Keeps the tab where the viewer dropped it and goes back.
     */
    public function __invoke(ChatRequest $request): RedirectResponse
    {
        $this->inboxes->move($request->recordId(), $request->afterInboxId(), $request->beforeInboxId());

        return $this->redirect->back();
    }
}
