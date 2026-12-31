<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Chat\Data\ChatTabData;
use Domain\Chat\Enums\ChatTabSide;
use Domain\Chat\Http\Requests\ChatCloseTabsRequest;
use Domain\Chat\Support\BrowserChats;
use Domain\Chat\Support\ChatTabReader;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\UrlGenerator;

/**
 * Closes the tabs of this browser around the tab of a chat, or all of them; the chats stay.
 */
final readonly class CloseChatTabsController
{
    public function __construct(
        private InboxesApi $inboxes,
        private CurrentActor $current,
        private BrowserChats $browser,
        private ChatTabReader $tabs,
        private Redirector $redirect,
        private UrlGenerator $addresses,
    ) {}

    /**
     * Closes the tabs and goes back; from the page of a chat that closed it goes to the chat that stays, or to the list.
     */
    public function __invoke(ChatCloseTabsRequest $request): RedirectResponse
    {
        $actor = $this->current->actor();
        $side = $request->side();
        $chat = $request->record();
        $closedIds = $side->closedAmong($this->tabIdsOf($actor, $chat), $chat->id);

        if ($closedIds === []) {
            return $this->redirect->back();
        }

        $this->browser->close($actor, ...$closedIds);

        $this->inboxes->hide(...$closedIds);

        if (! $this->wasOnPageOf($closedIds)) {
            return $this->redirect->back();
        }

        if ($side === ChatTabSide::All) {
            return $this->redirect->route('chats.index');
        }

        return $this->redirect->route('chats.show', $chat->id);
    }

    /**
     * The chats of the viewer's tabs, in their order.
     *
     * @param  Actor  $actor
     * @param  InboxContract  $chat
     * @return list<string>
     */
    private function tabIdsOf(Actor $actor, InboxContract $chat): array
    {
        $tabs = $this->tabs->tabsOf($actor, $chat);

        return array_map(static fn (ChatTabData $tab): string => $tab->key, $tabs);
    }

    /**
     * Whether the request came from the page of one of the chats.
     *
     * @param  list<string>  $chatIds
     * @return bool
     */
    private function wasOnPageOf(array $chatIds): bool
    {
        $previous = $this->addresses->previousPath();

        return array_any($chatIds, static fn (string $id): bool => str_starts_with($previous, "/chats/{$id}"));
    }
}
