<?php

declare(strict_types=1);

namespace Domain\Inboxes\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Responses\PageActionResponder;
use Domain\Inboxes\Http\Requests\InboxRequest;
use Domain\Inboxes\InboxesStore;
use Illuminate\Http\RedirectResponse;

/**
 * The Delete action of an inbox's reader.
 */
final readonly class DeleteInboxController
{
    public function __construct(
        private InboxesStore $inboxes,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Deletes the inbox with its messages and goes to the inboxes list, saying it is gone.
     */
    public function __invoke(InboxRequest $request): RedirectResponse
    {
        $inbox = $request->record()->asResource();
        $this->inboxes->delete($this->current->actor(), $inbox->id);
        $list = route('inboxes.index');

        return $this->responder->toWithNotice($list, $inbox->deletedNotice());
    }
}
