<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Routing\Redirector;

/**
 * Makes a chat one of the viewer's favorites, which stand first in the list of chats.
 */
final readonly class AddChatFavoriteController
{
    public function __construct(private InboxesApi $inboxes, private Redirector $redirect) {}

    /**
     * Adds the favorite and goes back. A request for JSON, sent by a page that is already left, gets nothing back.
     */
    public function __invoke(ChatRequest $request): RedirectResponse|Response
    {
        $this->inboxes->addFavorite($request->recordId());

        if ($request->expectsJson()) {
            return new Response(status: Response::HTTP_NO_CONTENT);
        }

        return $this->redirect->back();
    }
}
