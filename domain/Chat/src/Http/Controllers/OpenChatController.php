<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Chat\Http\Requests\ChatOpenRequest;
use Domain\Chat\Support\BrowserChats;
use Domain\Chat\Support\ShownMessageOpener;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Http\Response;

/**
 * Opens a chat for the viewer as its page shows it; the tabs follow through the live update the open sends, so the
 * answer carries nothing.
 */
final readonly class OpenChatController
{
    public function __construct(
        private InboxesApi $inboxes,
        private ShownMessageOpener $opener,
        private BrowserChats $browser,
        private CurrentActor $current,
    ) {}

    /**
     * Opens the chat in this browser, whose messages count as read from then on, and answers with no content.
     */
    public function __invoke(ChatOpenRequest $request): Response
    {
        $this->browser->open($this->current->actor(), $request->recordId());
        $this->inboxes->open($request->recordId());
        $this->opener->openNewest($request->record());

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
