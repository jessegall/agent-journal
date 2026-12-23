<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Middleware\LoadChildPage;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;

/**
 * Brings the viewer back to the chat they had open last, of those whose tab is still open. From a chat it leads to the
 * list of all chats, as it does when no tab is open.
 */
final readonly class OpenLastChatController
{
    public function __construct(
        private InboxesApi $inboxes,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Goes to the chat, or to the list.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $shownPath = (string) parse_url((string) $request->header(LoadChildPage::SHOWN_PAGE_HEADER), PHP_URL_PATH);

        if (! str_starts_with($shownPath, '/chats/')) {
            foreach ($this->inboxes->findMany(InboxFilters::shownTo($this->current->actor())->limit(1)) as $chat) {
                return $this->redirect->route('chats.show', $chat->id);
            }
        }

        return $this->redirect->route('chats.index');
    }
}
