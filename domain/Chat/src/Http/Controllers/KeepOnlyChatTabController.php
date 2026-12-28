<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\SeparateCommands;
use Domain\Chat\Http\Requests\ChatCloseOthersRequest;
use Domain\Chat\Support\BrowserChats;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Closes every tab of this browser but the one of the chat; the chats stay.
 */
final readonly class KeepOnlyChatTabController
{
    public function __construct(
        private InboxesApi $inboxes,
        private CurrentActor $current,
        private BrowserChats $browser,
        private Redirector $redirect,
    ) {}

    /**
     * Closes the other tabs and goes back.
     */
    #[SeparateCommands('Each other tab is closed on its own, and one that is already closed changes nothing.')]
    public function __invoke(ChatCloseOthersRequest $request): RedirectResponse
    {
        $actor = $this->current->actor();

        $otherIds = $this->browser->openOf($actor, static fn (InboxFilters $filters): InboxFilters => $filters->withMembers())
            ->pluck('id')
            ->reject($request->recordId());

        $this->browser->close($actor, ...$otherIds);

        foreach ($otherIds as $chatId) {
            $this->inboxes->hide($chatId);
        }

        return $this->redirect->back();
    }
}
