<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\SeparateCommands;
use App\Engine\Domains\Ids;
use Domain\Chat\Http\Requests\ChatCloseOthersRequest;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Closes every tab of the viewer but the one of the chat; the chats stay.
 */
final readonly class KeepOnlyChatTabController
{
    public function __construct(
        private InboxesApi $inboxes,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Closes the other tabs and goes back.
     */
    #[SeparateCommands('Each other tab is closed on its own, and one that is already closed changes nothing.')]
    public function __invoke(ChatCloseOthersRequest $request): RedirectResponse
    {
        $others = InboxFilters::shownTo($this->current->actor())->except($request->recordId());

        foreach ($this->inboxes->findMany($others, new Ids()) as $chatId) {
            $this->inboxes->hide($chatId);
        }

        return $this->redirect->back();
    }
}
