<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Inboxes\Data\UpdateInboxMemberData;
use Domain\Core\Inboxes\InboxesStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Closes the viewer's tab of a chat; the chat opens as a tab again when the viewer opens it.
 */
final readonly class CloseChatTabController
{
    public function __construct(
        private InboxesStore $inboxes,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Closes the chat's tab for the viewer and goes back.
     */
    public function __invoke(ChatRequest $request): RedirectResponse
    {
        $viewer = $this->current->actor();
        $inboxId = $request->recordId();
        $data = UpdateInboxMemberData::from(['isHidden' => true]);
        $this->inboxes->updateMember($viewer, $inboxId, $data);

        return $this->redirect->back();
    }
}
