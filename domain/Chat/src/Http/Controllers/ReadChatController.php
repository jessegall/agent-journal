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
 * Marks every message of a chat read by the viewer, as the chat page does while it shows the chat.
 */
final readonly class ReadChatController
{
    public function __construct(
        private InboxesStore $inboxes,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Records the viewer as a reader of the chat's unread messages and goes back.
     */
    public function __invoke(ChatRequest $request): RedirectResponse
    {
        $inboxId = $request->recordId();
        $viewer = $this->current->actor();

        foreach ($this->inboxes->unreadMessageIdsOf($inboxId, $viewer) as $messageId) {
            $this->inboxes->readMessage($viewer, $inboxId, $messageId);
        }

        if ($this->inboxes->isHiddenBy($viewer, $inboxId)) {
            $data = UpdateInboxMemberData::from(['isHidden' => false]);
            $this->inboxes->updateMember($viewer, $inboxId, $data);
        }

        return $this->redirect->back();
    }
}
